<?php

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('admin can list, create, update and deactivate attendants', function () {
    $organization = Organization::factory()->create();
    $admin = User::factory()->for($organization)->create();

    $this->actingAs($admin)
        ->post(route('attendants.store'), [
            'name' => 'Juliana Costa',
            'email' => 'juliana@paodemel.com.br',
            'code' => 'jul',
            'password' => 'segredo123',
        ])
        ->assertRedirect(route('attendants.index'));

    $attendant = User::query()->where('email', 'juliana@paodemel.com.br')->firstOrFail();

    expect($attendant->organization_id)->toBe($organization->id)
        ->and($attendant->role)->toBe(UserRole::Attendant)
        ->and($attendant->code)->toBe('JUL')
        ->and($attendant->active)->toBeTrue();

    $this->actingAs($admin)
        ->get(route('attendants.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('attendants/Index')
            ->has('attendants', 1)
        );

    $this->actingAs($admin)
        ->patch(route('attendants.update', $attendant), [
            'name' => 'Juliana Costa Silva',
            'email' => 'juliana@paodemel.com.br',
            'code' => 'JCS',
            'password' => '',
            'active' => false,
        ])
        ->assertRedirect(route('attendants.index'));

    expect($attendant->fresh())
        ->name->toBe('Juliana Costa Silva')
        ->code->toBe('JCS')
        ->active->toBeFalse();
});

test('attendants cannot access attendant management', function () {
    $attendant = User::factory()->attendant('MAR')->create();

    $this->actingAs($attendant)
        ->get(route('attendants.index'))
        ->assertForbidden();

    $this->actingAs($attendant)
        ->post(route('attendants.store'), [
            'name' => 'Outro',
            'email' => 'outro@paodemel.com.br',
            'code' => 'OUT',
            'password' => 'segredo123',
        ])
        ->assertForbidden();
});

test('duplicate attendant code within same organization is rejected', function () {
    $organization = Organization::factory()->create();
    $admin = User::factory()->for($organization)->create();
    User::factory()->for($organization)->attendant('JUL')->create();

    $this->actingAs($admin)
        ->post(route('attendants.store'), [
            'name' => 'Júlio Cesar',
            'email' => 'julio@paodemel.com.br',
            'code' => 'jul',
            'password' => 'segredo123',
        ])
        ->assertSessionHasErrors('code');
});

test('admin from another organization receives 404 when modifying an attendant', function () {
    $otherAdmin = User::factory()->create();
    $attendant = User::factory()->attendant('CAM')->create();

    $this->actingAs($otherAdmin)
        ->patch(route('attendants.update', $attendant), [
            'name' => 'Invadido',
            'email' => 'invadido@empresa.com.br',
            'code' => 'INV',
            'active' => false,
        ])
        ->assertNotFound();
});
