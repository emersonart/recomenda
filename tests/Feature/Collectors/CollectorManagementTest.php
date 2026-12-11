<?php

use App\Enums\AttendantMode;
use App\Enums\CollectorType;
use App\Models\Collector;
use App\Models\Organization;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('admin can list, create, update and regenerate token for collectors', function () {
    $organization = Organization::factory()->create();
    $admin = User::factory()->for($organization)->create();
    $attendant = User::factory()->for($organization)->attendant('JUL')->create();

    $this->actingAs($admin)
        ->post(route('collectors.store'), [
            'name' => 'WhatsApp Pós-venda',
            'type' => CollectorType::Link->value,
            'question' => 'De 0 a 10, você indicaria nossa padaria?',
            'color' => '#18181b',
            'attendant_mode' => AttendantMode::Ask->value,
        ])
        ->assertRedirect(route('collectors.index'));

    $linkCollector = Collector::query()->where('name', 'WhatsApp Pós-venda')->firstOrFail();

    expect($linkCollector->type)->toBe(CollectorType::Link);

    $this->actingAs($admin)
        ->post(route('collectors.store'), [
            'name' => 'Balcão Centro',
            'question' => 'De 0 a 10, você indicaria nossa padaria?',
            'color' => '#b45309',
            'attendant_mode' => AttendantMode::Fixed->value,
            'fixed_attendant_id' => $attendant->id,
        ])
        ->assertRedirect(route('collectors.index'));

    $collector = Collector::query()->where('name', 'Balcão Centro')->firstOrFail();
    $originalToken = $collector->token;

    expect($collector->organization_id)->toBe($organization->id)
        ->and($collector->type)->toBe(CollectorType::Kiosk)
        ->and($collector->attendant_mode)->toBe(AttendantMode::Fixed)
        ->and($collector->fixed_attendant_id)->toBe($attendant->id)
        ->and($collector->active)->toBeTrue();

    $this->actingAs($admin)
        ->get(route('collectors.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('collectors/Index')
            ->has('collectors', 2)
            ->has('attendants', 1)
        );

    $this->actingAs($admin)
        ->patch(route('collectors.update', $collector), [
            'name' => 'Caixa 1',
            'question' => 'Como foi seu atendimento hoje?',
            'color' => '#18181b',
            'attendant_mode' => AttendantMode::Code->value,
            'fixed_attendant_id' => $attendant->id,
            'active' => false,
        ])
        ->assertRedirect(route('collectors.index'));

    expect($collector->fresh())
        ->name->toBe('Caixa 1')
        ->attendant_mode->toBe(AttendantMode::Code)
        ->fixed_attendant_id->toBeNull()
        ->active->toBeFalse();

    $this->actingAs($admin)
        ->post(route('collectors.token', $collector))
        ->assertRedirect(route('collectors.index'));

    expect($collector->fresh()?->token)->not->toBe($originalToken);
});

test('collector rejects fixed attendant from another organization', function () {
    $organization = Organization::factory()->create();
    $admin = User::factory()->for($organization)->create();
    $foreignAttendant = User::factory()->attendant('EXT')->create();

    $this->actingAs($admin)
        ->post(route('collectors.store'), [
            'name' => 'Caixa 1',
            'question' => 'Como foi seu atendimento?',
            'color' => '#18181b',
            'attendant_mode' => AttendantMode::Fixed->value,
            'fixed_attendant_id' => $foreignAttendant->id,
        ])
        ->assertSessionHasErrors('fixed_attendant_id');
});

test('attendants cannot access collector management', function () {
    $attendant = User::factory()->attendant('JUL')->create();

    $this->actingAs($attendant)
        ->get(route('collectors.index'))
        ->assertForbidden();

    $this->actingAs($attendant)
        ->post(route('collectors.store'), [
            'name' => 'Totem',
            'question' => 'Nota?',
            'color' => '#18181b',
        ])
        ->assertForbidden();
});

test('admin from another organization receives 404 when modifying a collector', function () {
    $otherAdmin = User::factory()->create();
    $collector = Collector::factory()->create();

    $this->actingAs($otherAdmin)
        ->patch(route('collectors.update', $collector), [
            'name' => 'Invadido',
            'question' => 'Invadido',
            'color' => '#18181b',
            'active' => false,
        ])
        ->assertNotFound();

    $this->actingAs($otherAdmin)
        ->post(route('collectors.token', $collector))
        ->assertNotFound();
});
