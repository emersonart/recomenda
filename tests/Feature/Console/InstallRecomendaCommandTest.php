<?php

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;

test('recomenda:install creates an organization and admin user', function () {
    $this->artisan('recomenda:install')
        ->expectsQuestion('Nome da organização', 'Cafeteria Grão Fino')
        ->expectsQuestion('Nome do administrador', 'Mariana Souza')
        ->expectsQuestion('E-mail do administrador', 'mariana@graofino.com.br')
        ->expectsQuestion('Senha do administrador (mínimo 8 caracteres)', 'segredo123')
        ->expectsOutputToContain('Organização e administrador criados com sucesso.')
        ->assertSuccessful();

    $organization = Organization::query()->where('name', 'Cafeteria Grão Fino')->first();
    $admin = User::query()->where('email', 'mariana@graofino.com.br')->first();

    expect($organization)->not->toBeNull()
        ->and($admin)->not->toBeNull()
        ->and($admin?->organization_id)->toBe($organization?->id)
        ->and($admin?->role)->toBe(UserRole::Admin)
        ->and($admin?->active)->toBeTrue();
});

test('recomenda:install fails when admin email already exists', function () {
    User::factory()->create(['email' => 'admin@graofino.com.br']);

    $this->artisan('recomenda:install')
        ->expectsQuestion('Nome da organização', 'Cafeteria Grão Fino')
        ->expectsQuestion('Nome do administrador', 'Mariana Souza')
        ->expectsQuestion('E-mail do administrador', 'admin@graofino.com.br')
        ->expectsQuestion('Senha do administrador (mínimo 8 caracteres)', 'segredo123')
        ->assertFailed();
});
