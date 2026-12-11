<?php

use App\Models\Collector;
use App\Models\Organization;
use App\Models\Response;
use App\Models\User;

test('guests are redirected to login when exporting responses', function () {
    $this->get(route('responses.export'))
        ->assertRedirect(route('login'));
});

test('admin exports filtered csv with utf-8 bom, headers and tenant isolation', function () {
    $organization = Organization::factory()->create();
    $otherOrg = Organization::factory()->create();

    $admin = User::factory()->for($organization)->create();
    $juliana = User::factory()->for($organization)->attendant('JUL')->create(['name' => 'Juliana Costa']);

    $balcao = Collector::factory()->for($organization)->create(['name' => 'Balcão Principal']);
    $caixa = Collector::factory()->for($organization)->create(['name' => 'Caixa 2']);
    $foreignCollector = Collector::factory()->for($otherOrg)->create(['name' => 'Outro']);

    Response::factory()->create([
        'collector_id' => $balcao->id,
        'attendant_id' => $juliana->id,
        'score' => 10,
        'source' => 'kiosk',
        'comment' => 'Ótimo atendimento.',
        'created_at' => now()->subDays(2),
    ]);

    Response::factory()->create([
        'collector_id' => $balcao->id,
        'attendant_id' => $juliana->id,
        'score' => 4,
        'source' => 'whatsapp',
        'comment' => '=1+1 formula suspeita',
        'created_at' => now()->subDays(2),
    ]);

    Response::factory()->create([
        'collector_id' => $caixa->id,
        'score' => 9,
        'source' => 'link',
        'created_at' => now()->subDays(20),
    ]);

    Response::factory()->create([
        'collector_id' => $foreignCollector->id,
        'score' => 0,
        'comment' => 'De outra empresa',
    ]);

    $response = $this->actingAs($admin)->get(route('responses.export', [
        'period' => '7',
        'collector' => $balcao->id,
        'detractors_only' => '1',
    ]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $csv = $response->streamedContent();

    expect($csv)
        ->toStartWith("\xEF\xBB\xBF")
        ->toContain('Data;Nota;Classificação;Coletor;Atendente;Código;Origem;Comentário')
        ->toContain('4;Detrator;"Balcão Principal";"Juliana Costa";JUL;whatsapp;"\'=1+1 formula suspeita"')
        ->not->toContain('Ótimo atendimento.')
        ->not->toContain('De outra empresa');
});

test('attendant export only includes their own responses and ignores foreign collector filter', function () {
    $organization = Organization::factory()->create();
    $otherOrg = Organization::factory()->create();

    $juliana = User::factory()->for($organization)->attendant('JUL')->create(['name' => 'Juliana Costa']);
    $marcos = User::factory()->for($organization)->attendant('MAR')->create(['name' => 'Marcos Oliveira']);
    $collector = Collector::factory()->for($organization)->create(['name' => 'Balcão']);
    $foreignCollector = Collector::factory()->for($otherOrg)->create();

    Response::factory()->create([
        'collector_id' => $collector->id,
        'attendant_id' => $juliana->id,
        'score' => 10,
        'comment' => 'Atendimento da Juliana.',
    ]);

    Response::factory()->create([
        'collector_id' => $collector->id,
        'attendant_id' => $marcos->id,
        'score' => 5,
        'comment' => 'Atendimento do Marcos.',
    ]);

    $csv = $this->actingAs($juliana)
        ->get(route('responses.export', ['collector' => $foreignCollector->id]))
        ->assertOk()
        ->streamedContent();

    expect($csv)
        ->toContain('Atendimento da Juliana.')
        ->not->toContain('Atendimento do Marcos.');
});
