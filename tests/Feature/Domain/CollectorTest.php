<?php

use App\Enums\CollectorType;
use App\Models\Collector;
use App\Models\Organization;

test('collector generates a public token on creation and belongs to an organization', function () {
    $organization = Organization::factory()->create();
    $collector = Collector::factory()->for($organization)->create();

    expect($collector->token)->toBeString()->toHaveLength(32)
        ->and($collector->type)->toBe(CollectorType::Kiosk)
        ->and($collector->active)->toBeTrue()
        ->and($collector->organization->is($organization))->toBeTrue()
        ->and($organization->collectors)->toHaveCount(1);
});

test('collector preserves a custom token when provided', function () {
    $collector = Collector::factory()->create(['token' => 'balcao-centro-01']);

    expect($collector->token)->toBe('balcao-centro-01');
});
