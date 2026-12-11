<?php

use App\Enums\AttendantMode;
use App\Enums\CollectorType;
use App\Jobs\SendDetractorWebhook;
use App\Models\Collector;
use App\Models\Organization;
use App\Models\Response;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

test('active widget returns config json and rejects inactive or non-widget collectors', function () {
    $organization = Organization::factory()->create(['name' => 'Padaria Pão de Mel']);
    $widget = Collector::factory()->for($organization)->create([
        'name' => 'Site Principal',
        'type' => CollectorType::Widget,
        'attendant_mode' => AttendantMode::Ask,
    ]);
    $juliana = User::factory()->for($organization)->attendant('JUL')->create(['name' => 'Juliana Costa']);
    User::factory()->for($organization)->attendant('MAR')->inactive()->create();

    $inactive = Collector::factory()->for($organization)->inactive()->create(['type' => CollectorType::Widget]);
    $kiosk = Collector::factory()->for($organization)->create(['type' => CollectorType::Kiosk]);

    $this->getJson(route('api.widget.show', $widget))
        ->assertOk()
        ->assertJsonPath('organization_name', 'Padaria Pão de Mel')
        ->assertJsonPath('name', 'Site Principal')
        ->assertJsonCount(1, 'attendants')
        ->assertJsonPath('attendants.0.id', $juliana->id);

    $this->getJson(route('api.widget.show', $inactive))->assertNotFound();
    $this->getJson(route('api.widget.show', $kiosk))->assertNotFound();
});

test('widget api stores response, resolves attendant code, enforces mode and dispatches detractor webhook', function () {
    Queue::fake();

    $organization = Organization::factory()->create([
        'detractor_webhook_url' => 'https://hooks.paodemel.com.br/nps',
    ]);
    $widget = Collector::factory()->for($organization)->create([
        'type' => CollectorType::Widget,
        'attendant_mode' => AttendantMode::Code,
    ]);
    $attendant = User::factory()->for($organization)->attendant('JUL')->create();

    $this->postJson(route('api.widget.store', $widget), [
        'score' => 5,
        'comment' => 'Site travou no checkout.',
        'attendant_code' => 'jul',
        'source' => 'https://paodemel.com.br/checkout',
    ])
        ->assertCreated()
        ->assertJsonStructure(['id']);

    $response = Response::query()->firstOrFail();

    expect($response)
        ->score->toBe(5)
        ->attendant_id->toBe($attendant->id)
        ->comment->toBe('Site travou no checkout.')
        ->source->toBe('https://paodemel.com.br/checkout');

    Queue::assertPushed(SendDetractorWebhook::class, 1);
});

test('widget api rejects invalid score and foreign attendant', function () {
    $organization = Organization::factory()->create();
    $widget = Collector::factory()->for($organization)->create(['type' => CollectorType::Widget]);
    $foreignAttendant = User::factory()->attendant('EXT')->create();

    $this->postJson(route('api.widget.store', $widget), ['score' => 11])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('score');

    $this->postJson(route('api.widget.store', $widget), [
        'score' => 9,
        'attendant_id' => $foreignAttendant->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('attendant_id');
});
