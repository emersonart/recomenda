<?php

use App\Enums\AttendantMode;
use App\Enums\CollectorType;
use App\Models\Collector;
use App\Models\Organization;
use App\Models\Response;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('active kiosk renders with active attendants from the same organization only', function () {
    $organization = Organization::factory()->create(['name' => 'Padaria Pão de Mel']);
    $otherOrg = Organization::factory()->create();

    $collector = Collector::factory()->for($organization)->create(['name' => 'Balcão Principal']);

    $activeAttendant = User::factory()->for($organization)->attendant('JUL')->create(['name' => 'Juliana Costa']);
    User::factory()->for($organization)->attendant('MAR')->inactive()->create(['name' => 'Marcos Oliveira']);
    User::factory()->for($otherOrg)->attendant('CAM')->create(['name' => 'Camila Ferreira']);

    $this->get(route('kiosk.show', $collector))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kiosk/Show')
            ->where('collector.organization_name', 'Padaria Pão de Mel')
            ->has('attendants', 1)
            ->where('attendants.0.id', $activeAttendant->id)
        );
});

test('inactive or non-kiosk collectors return 404 on get and post', function () {
    $inactive = Collector::factory()->inactive()->create();
    $linkCollector = Collector::factory()->create(['type' => CollectorType::Link]);

    $this->get(route('kiosk.show', $inactive))->assertNotFound();
    $this->post(route('kiosk.store', $inactive), ['score' => 9])->assertNotFound();

    $this->get(route('kiosk.show', $linkCollector))->assertNotFound();
    $this->post(route('kiosk.store', $linkCollector), ['score' => 9])->assertNotFound();
});

test('kiosk stores valid response with and without attendant and comment', function () {
    $organization = Organization::factory()->create();
    $collector = Collector::factory()->for($organization)->create();
    $attendant = User::factory()->for($organization)->attendant('JUL')->create();

    $this->post(route('kiosk.store', $collector), [
        'score' => 10,
        'attendant_id' => $attendant->id,
        'comment' => '  Atendimento excelente!  ',
    ])->assertRedirect(route('kiosk.show', $collector));

    $this->post(route('kiosk.store', $collector), [
        'score' => 7,
        'attendant_id' => null,
        'comment' => '   ',
    ])->assertRedirect(route('kiosk.show', $collector));

    expect(Response::query()->count())->toBe(2);

    $first = Response::query()->first();
    $second = Response::query()->latest('id')->first();

    expect($first)
        ->score->toBe(10)
        ->attendant_id->toBe($attendant->id)
        ->comment->toBe('Atendimento excelente!')
        ->source->toBe('kiosk')
        ->and($second)
        ->score->toBe(7)
        ->attendant_id->toBeNull()
        ->comment->toBeNull()
        ->source->toBe('kiosk');
});

test('kiosk rejects out-of-range score, inactive attendant, and foreign attendant', function () {
    $organization = Organization::factory()->create();
    $otherOrg = Organization::factory()->create();
    $collector = Collector::factory()->for($organization)->create();

    $inactiveAttendant = User::factory()->for($organization)->attendant('MAR')->inactive()->create();
    $foreignAttendant = User::factory()->for($otherOrg)->attendant('CAM')->create();

    $this->post(route('kiosk.store', $collector), ['score' => 11])
        ->assertSessionHasErrors('score');

    $this->post(route('kiosk.store', $collector), ['score' => -1])
        ->assertSessionHasErrors('score');

    $this->post(route('kiosk.store', $collector), [
        'score' => 9,
        'attendant_id' => $inactiveAttendant->id,
    ])->assertSessionHasErrors('attendant_id');

    $this->post(route('kiosk.store', $collector), [
        'score' => 9,
        'attendant_id' => $foreignAttendant->id,
    ])->assertSessionHasErrors('attendant_id');
});

test('kiosk enforces collector attendant mode for none, fixed and code', function () {
    $organization = Organization::factory()->create();
    $juliana = User::factory()->for($organization)->attendant('JUL')->create();
    $marcos = User::factory()->for($organization)->attendant('MAR')->create();

    $noneCollector = Collector::factory()->for($organization)->create([
        'attendant_mode' => AttendantMode::None,
    ]);

    $fixedCollector = Collector::factory()->for($organization)->create([
        'attendant_mode' => AttendantMode::Fixed,
        'fixed_attendant_id' => $juliana->id,
    ]);

    $codeCollector = Collector::factory()->for($organization)->create([
        'attendant_mode' => AttendantMode::Code,
    ]);

    $this->get(route('kiosk.show', $noneCollector))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('collector.attendant_mode', 'none')
            ->has('attendants', 0)
        );

    $this->post(route('kiosk.store', $noneCollector), [
        'score' => 9,
        'attendant_id' => $juliana->id,
    ])->assertRedirect();

    $this->post(route('kiosk.store', $fixedCollector), [
        'score' => 10,
        'attendant_id' => $marcos->id,
    ])->assertRedirect();

    $this->post(route('kiosk.store', $codeCollector), [
        'score' => 8,
        'attendant_id' => $marcos->id,
    ])->assertRedirect();

    expect($noneCollector->responses()->first()?->attendant_id)->toBeNull()
        ->and($fixedCollector->responses()->first()?->attendant_id)->toBe($juliana->id)
        ->and($codeCollector->responses()->first()?->attendant_id)->toBe($marcos->id);
});
