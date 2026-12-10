<?php

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\QueryException;

test('user belongs to an organization and exposes role helpers', function () {
    $organization = Organization::factory()->create(['name' => 'Padaria Pão de Mel']);
    $admin = User::factory()->for($organization)->create();
    $attendant = User::factory()->for($organization)->attendant('JUL')->create();

    expect($admin->organization->is($organization))->toBeTrue()
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and($admin->isAdmin())->toBeTrue()
        ->and($admin->isAttendant())->toBeFalse()
        ->and($attendant->role)->toBe(UserRole::Attendant)
        ->and($attendant->code)->toBe('JUL')
        ->and($attendant->isAttendant())->toBeTrue()
        ->and($organization->users)->toHaveCount(2);
});

test('attendant code is unique within the same organization but allowed across organizations', function () {
    $firstOrg = Organization::factory()->create();
    $secondOrg = Organization::factory()->create();

    User::factory()->for($firstOrg)->attendant('JUL')->create();
    User::factory()->for($secondOrg)->attendant('JUL')->create();

    expect(fn () => User::factory()->for($firstOrg)->attendant('JUL')->create())
        ->toThrow(QueryException::class);
});
