<?php

use App\Models\Collector;
use App\Models\Organization;
use App\Models\Response;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login from dashboard', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

test('admin sees organization nps summary, breakdowns and comments', function () {
    $organization = Organization::factory()->create(['name' => 'Padaria Pão de Mel']);
    $admin = User::factory()->for($organization)->create();
    $attendant = User::factory()->for($organization)->attendant('JUL')->create(['name' => 'Juliana Costa']);
    $collector = Collector::factory()->for($organization)->create(['name' => 'Balcão Principal']);

    Response::factory()->create([
        'collector_id' => $collector->id,
        'attendant_id' => $attendant->id,
        'score' => 10,
        'comment' => 'Atendimento excelente.',
    ]);

    Response::factory()->create([
        'collector_id' => $collector->id,
        'attendant_id' => $attendant->id,
        'score' => 5,
        'comment' => 'Demorou no caixa.',
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('organization.name', 'Padaria Pão de Mel')
            ->where('isAdmin', true)
            ->where('summary.total', 2)
            ->where('summary.score', 0)
            ->has('byCollector', 1)
            ->has('byAttendant', 1)
            ->has('comments.data', 2)
        );
});

test('filters by period, collector and detractors_only and ignores foreign collectors', function () {
    $organization = Organization::factory()->create();
    $otherOrg = Organization::factory()->create();
    $admin = User::factory()->for($organization)->create();

    $balcao = Collector::factory()->for($organization)->create(['name' => 'Balcão']);
    $caixa = Collector::factory()->for($organization)->create(['name' => 'Caixa 2']);
    $foreignCollector = Collector::factory()->for($otherOrg)->create(['name' => 'Outro']);

    Response::factory()->create([
        'collector_id' => $balcao->id,
        'score' => 10,
        'comment' => 'Ótimo!',
        'created_at' => now()->subDays(2),
    ]);

    Response::factory()->create([
        'collector_id' => $balcao->id,
        'score' => 4,
        'comment' => 'Fila grande.',
        'created_at' => now()->subDays(2),
    ]);

    Response::factory()->create([
        'collector_id' => $caixa->id,
        'score' => 9,
        'comment' => 'Rápido.',
        'created_at' => now()->subDays(20),
    ]);

    Response::factory()->create([
        'collector_id' => $foreignCollector->id,
        'score' => 0,
        'comment' => 'De outra empresa.',
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard', [
            'period' => '7',
            'collector' => $balcao->id,
            'detractors_only' => '1',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.period', '7')
            ->where('filters.collector', $balcao->id)
            ->where('filters.detractors_only', true)
            ->where('summary.total', 2)
            ->has('comments.data', 1)
            ->where('comments.data.0.comment', 'Fila grande.')
        );

    $this->actingAs($admin)
        ->get(route('dashboard', ['collector' => $foreignCollector->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.collector', null)
            ->where('summary.total', 3)
        );
});

test('attendant only sees their own responses and no team breakdown', function () {
    $organization = Organization::factory()->create();
    $juliana = User::factory()->for($organization)->attendant('JUL')->create(['name' => 'Juliana Costa']);
    $marcos = User::factory()->for($organization)->attendant('MAR')->create(['name' => 'Marcos Oliveira']);
    $collector = Collector::factory()->for($organization)->create();

    Response::factory()->create([
        'collector_id' => $collector->id,
        'attendant_id' => $juliana->id,
        'score' => 10,
        'comment' => 'Parabéns Juliana!',
    ]);

    Response::factory()->create([
        'collector_id' => $collector->id,
        'attendant_id' => $marcos->id,
        'score' => 3,
        'comment' => 'Demorou.',
    ]);

    $this->actingAs($juliana)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('isAdmin', false)
            ->where('summary.total', 1)
            ->where('summary.score', 100)
            ->has('byAttendant', 0)
            ->has('comments.data', 1)
            ->where('comments.data.0.comment', 'Parabéns Juliana!')
        );
});
