<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InstallRecomendaCommand extends Command
{
    protected $signature = 'recomenda:install';

    protected $description = 'Cria a organização inicial e o usuário administrador';

    public function handle(): int
    {
        $organizationName = (string) $this->ask('Nome da organização');
        $adminName = (string) $this->ask('Nome do administrador');
        $adminEmail = (string) $this->ask('E-mail do administrador');
        $adminPassword = (string) $this->secret('Senha do administrador (mínimo 8 caracteres)');

        $validator = Validator::make([
            'organization_name' => $organizationName,
            'name' => $adminName,
            'email' => $adminEmail,
            'password' => $adminPassword,
        ], [
            'organization_name' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($organizationName, $adminName, $adminEmail, $adminPassword): void {
            $organization = Organization::query()->create([
                'name' => trim($organizationName),
            ]);

            User::query()->create([
                'organization_id' => $organization->id,
                'name' => trim($adminName),
                'email' => strtolower(trim($adminEmail)),
                'role' => UserRole::Admin,
                'active' => true,
                'email_verified_at' => now(),
                'password' => $adminPassword,
            ]);
        });

        $this->info('Organização e administrador criados com sucesso.');

        return self::SUCCESS;
    }
}
