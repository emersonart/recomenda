<?php

namespace Database\Seeders;

use App\Enums\CollectorType;
use App\Models\Collector;
use App\Models\Organization;
use App\Models\Response;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $organization = Organization::factory()->create([
            'name' => 'Padaria Pão de Mel',
        ]);

        User::factory()->for($organization)->create([
            'name' => 'Emerson Silva',
            'email' => 'admin@paodemel.com.br',
        ]);

        $attendants = collect([
            ['name' => 'Juliana Costa', 'email' => 'juliana@paodemel.com.br', 'code' => 'JUL'],
            ['name' => 'Marcos Oliveira', 'email' => 'marcos@paodemel.com.br', 'code' => 'MAR'],
            ['name' => 'Camila Ferreira', 'email' => 'camila@paodemel.com.br', 'code' => 'CAM'],
        ])->map(fn (array $data) => User::factory()
            ->for($organization)
            ->attendant($data['code'])
            ->create([
                'name' => $data['name'],
                'email' => $data['email'],
            ]));

        $collectors = collect([
            Collector::factory()->for($organization)->create([
                'name' => 'Balcão Principal',
                'type' => CollectorType::Kiosk,
                'question' => 'De 0 a 10, o quanto você recomendaria a Padaria Pão de Mel?',
                'color' => '#b45309',
            ]),
            Collector::factory()->for($organization)->create([
                'name' => 'Caixa 2',
                'type' => CollectorType::Kiosk,
                'question' => 'De 0 a 10, como foi seu atendimento hoje?',
                'color' => '#2563eb',
            ]),
        ]);

        $promoterComments = [
            'Pão francês sempre quentinho e atendimento muito rápido.',
            'A Juliana sempre lembra do meu pedido, faz diferença.',
            'Café passado na hora e ambiente bem limpo.',
            'Melhor pão de queijo do bairro, venho quase todo dia.',
            'Atendimento educado mesmo no horário de pico.',
        ];

        $passiveComments = [
            'Bom atendimento, só o café estava um pouco morno.',
            'Tudo certo, mas a fila do caixa estava lenta hoje.',
            'Os salgados são ótimos, poderia ter mais opções integrais.',
        ];

        $detractorComments = [
            'Pão francês acabou às 18h de novo.',
            'Esperei quase 15 minutos para pagar no caixa.',
            'Faltou troco e não tinha ninguém para ajudar no balcão.',
            'Pedido veio errado na sacola e só percebi em casa.',
        ];

        $rows = [];

        for ($i = 0; $i < 350; $i++) {
            $roll = random_int(1, 100);

            if ($roll <= 65) {
                $score = random_int(9, 10);
                $pool = $promoterComments;
            } elseif ($roll <= 85) {
                $score = random_int(7, 8);
                $pool = $passiveComments;
            } else {
                $score = random_int(0, 6);
                $pool = $detractorComments;
            }

            $comment = random_int(1, 100) <= 25
                ? $pool[array_rand($pool)]
                : null;

            $createdAt = now()
                ->subDays(random_int(0, 89))
                ->setHour(random_int(7, 20))
                ->setMinute(random_int(0, 59));

            $attendantId = random_int(1, 100) <= 85
                ? $attendants->random()->id
                : null;

            $rows[] = [
                'collector_id' => $collectors->random()->id,
                'attendant_id' => $attendantId,
                'score' => $score,
                'comment' => $comment,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        Response::query()->insert($rows);
    }
}
