<?php

use App\Enums\AttendantMode;
use App\Enums\CollectorType;
use App\Jobs\SendDetractorWebhook;
use App\Models\Collector;
use App\Models\Organization;
use App\Models\Response;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

test('kiosk sync api stores response and preserves client_created_at', function () {
    Queue::fake();

    $organization = Organization::factory()->create([
        'detractor_webhook_url' => 'https://hooks.paodemel.com.br/nps',
    ]);
    $collector = Collector::factory()->for($organization)->create();
    $attendant = User::factory()->for($organization)->attendant('JUL')->create();

    $clientTime = now()->subHours(3)->startOfSecond()->toIso8601String();

    $this->postJson(route('api.kiosk.store', $collector), [
        'score' => 5,
        'attendant_id' => $attendant->id,
        'comment' => 'Sem internet na hora, sincronizado depois.',
        'client_created_at' => $clientTime,
    ])
        ->assertCreated()
        ->assertJsonStructure(['id']);

    $response = Response::query()->firstOrFail();

    expect($response)
        ->score->toBe(5)
        ->attendant_id->toBe($attendant->id)
        ->source->toBe('kiosk')
        ->comment->toBe('Sem internet na hora, sincronizado depois.')
        ->and($response->created_at?->toIso8601String())->toBe($clientTime);

    Queue::assertPushed(SendDetractorWebhook::class, 1);
});

test('kiosk sync api returns 404 for inactive or non-kiosk collectors', function () {
    $inactive = Collector::factory()->inactive()->create();
    $linkCollector = Collector::factory()->create(['type' => CollectorType::Link]);

    $this->postJson(route('api.kiosk.store', $inactive), ['score' => 9])->assertNotFound();
    $this->postJson(route('api.kiosk.store', $linkCollector), ['score' => 9])->assertNotFound();
});

test('kiosk sync api enforces attendant mode and validates inputs', function () {
    $organization = Organization::factory()->create();
    $juliana = User::factory()->for($organization)->attendant('JUL')->create();
    $foreign = User::factory()->attendant('EXT')->create();

    $fixedCollector = Collector::factory()->for($organization)->create([
        'attendant_mode' => AttendantMode::Fixed,
        'fixed_attendant_id' => $juliana->id,
    ]);

    $askCollector = Collector::factory()->for($organization)->create([
        'attendant_mode' => AttendantMode::Ask,
    ]);

    $this->postJson(route('api.kiosk.store', $fixedCollector), [
        'score' => 10,
        'attendant_id' => null,
    ])->assertCreated();

    expect($fixedCollector->responses()->first()?->attendant_id)->toBe($juliana->id);

    $this->postJson(route('api.kiosk.store', $askCollector), [
        'score' => 12,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('score');

    $this->postJson(route('api.kiosk.store', $askCollector), [
        'score' => 9,
        'attendant_id' => $foreign->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('attendant_id');
});
