<?php

use App\Models\Collector;
use App\Models\Organization;
use App\Models\Response;
use App\Models\User;

test('response belongs to collector and optional attendant', function () {
    $organization = Organization::factory()->create();
    $collector = Collector::factory()->for($organization)->create();
    $attendant = User::factory()->for($organization)->attendant('MAR')->create();

    $response = Response::factory()->create([
        'collector_id' => $collector->id,
        'attendant_id' => $attendant->id,
        'score' => 9,
        'comment' => 'Atendimento rápido no caixa.',
    ]);

    expect($response->collector->is($collector))->toBeTrue()
        ->and($response->attendant?->is($attendant))->toBeTrue()
        ->and($response->score)->toBe(9)
        ->and($collector->responses)->toHaveCount(1);
});

test('deleting an attendant preserves the response with null attendant_id', function () {
    $organization = Organization::factory()->create();
    $collector = Collector::factory()->for($organization)->create();
    $attendant = User::factory()->for($organization)->attendant('CAM')->create();

    $response = Response::factory()->create([
        'collector_id' => $collector->id,
        'attendant_id' => $attendant->id,
        'score' => 10,
    ]);

    $attendant->delete();

    expect($response->fresh()?->attendant_id)->toBeNull();
});
