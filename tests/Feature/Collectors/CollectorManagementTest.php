<?php

use App\Enums\CollectorType;
use App\Models\Collector;
use App\Models\Organization;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('admin can list, create, update and regenerate token for collectors', function () {
    $organization = Organization::factory()->create();
    $admin = User::factory()->for($organization)->create();

    $this->actingAs($admin)
        ->post(route('collectors.store'), [
            'name' => 'Balcão Centro',
            'question' => 'De 0 a 10, você indicaria nossa padaria?',
            'color' => '#b45309',
        ])
        ->assertRedirect(route('collectors.index'));

    $collector = Collector::query()->where('name', 'Balcão Centro')->firstOrFail();
    $originalToken = $collector->token;

    expect($collector->organization_id)->toBe($organization->id)
        ->and($collector->type)->toBe(CollectorType::Kiosk)
        ->and($collector->active)->toBeTrue();

    $this->actingAs($admin)
        ->get(route('collectors.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('collectors/Index')
            ->has('collectors', 1)
        );

    $this->actingAs($admin)
        ->patch(route('collectors.update', $collector), [
            'name' => 'Caixa 1',
            'question' => 'Como foi seu atendimento hoje?',
            'color' => '#18181b',
            'active' => false,
        ])
        ->assertRedirect(route('collectors.index'));

    expect($collector->fresh())
        ->name->toBe('Caixa 1')
        ->active->toBeFalse();

    $this->actingAs($admin)
        ->post(route('collectors.token', $collector))
        ->assertRedirect(route('collectors.index'));

    expect($collector->fresh()?->token)->not->toBe($originalToken);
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
