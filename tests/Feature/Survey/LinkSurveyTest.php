<?php

use App\Enums\AttendantMode;
use App\Enums\CollectorType;
use App\Models\Collector;
use App\Models\Organization;
use App\Models\Response;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('active link collector renders survey and resolves attendant code and utm source', function () {
    $organization = Organization::factory()->create(['name' => 'Padaria Pão de Mel']);
    $collector = Collector::factory()->for($organization)->create([
        'type' => CollectorType::Link,
        'attendant_mode' => AttendantMode::Ask,
    ]);
    $juliana = User::factory()->for($organization)->attendant('JUL')->create(['name' => 'Juliana Costa']);

    $this->get(route('survey.show', ['collector' => $collector, 'a' => 'jul', 'utm_source' => 'whatsapp']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('survey/Show')
            ->where('collector.organization_name', 'Padaria Pão de Mel')
            ->where('preselectedAttendant.id', $juliana->id)
            ->where('source', 'whatsapp')
            ->has('attendants', 0)
        );
});

test('inactive or kiosk collectors return 404 on link survey routes', function () {
    $inactive = Collector::factory()->inactive()->create(['type' => CollectorType::Link]);
    $kiosk = Collector::factory()->create(['type' => CollectorType::Kiosk]);

    $this->get(route('survey.show', $inactive))->assertNotFound();
    $this->post(route('survey.store', $inactive), ['score' => 9])->assertNotFound();

    $this->get(route('survey.show', $kiosk))->assertNotFound();
    $this->post(route('survey.store', $kiosk), ['score' => 9])->assertNotFound();
});

test('link survey stores response with score, comment, attendant and source', function () {
    $organization = Organization::factory()->create();
    $collector = Collector::factory()->for($organization)->create([
        'type' => CollectorType::Link,
        'attendant_mode' => AttendantMode::Ask,
    ]);
    $attendant = User::factory()->for($organization)->attendant('MAR')->create();

    $this->post(route('survey.store', $collector), [
        'score' => 9,
        'attendant_id' => $attendant->id,
        'comment' => 'Entrega rápida.',
        'source' => 'whatsapp',
    ])->assertRedirect(route('survey.show', $collector));

    $response = Response::query()->firstOrFail();

    expect($response)
        ->score->toBe(9)
        ->attendant_id->toBe($attendant->id)
        ->comment->toBe('Entrega rápida.')
        ->source->toBe('whatsapp');
});

test('link survey rejects foreign or inactive attendant', function () {
    $organization = Organization::factory()->create();
    $collector = Collector::factory()->for($organization)->create(['type' => CollectorType::Link]);

    $inactive = User::factory()->for($organization)->attendant('MAR')->inactive()->create();
    $foreign = User::factory()->attendant('EXT')->create();

    $this->post(route('survey.store', $collector), [
        'score' => 10,
        'attendant_id' => $inactive->id,
    ])->assertSessionHasErrors('attendant_id');

    $this->post(route('survey.store', $collector), [
        'score' => 10,
        'attendant_id' => $foreign->id,
    ])->assertSessionHasErrors('attendant_id');
});
