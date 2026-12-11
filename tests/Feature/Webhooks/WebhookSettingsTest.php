<?php

use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

test('admin can view and update detractor webhook settings and manage secret', function () {
    $organization = Organization::factory()->create();
    $admin = User::factory()->for($organization)->create();

    $this->actingAs($admin)
        ->get(route('webhooks.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('webhooks/Edit')
            ->where('detractor_webhook_url', null)
            ->where('has_secret', false)
        );

    $this->actingAs($admin)
        ->patch(route('webhooks.update'), [
            'detractor_webhook_url' => 'https://hooks.paodemel.com.br/nps',
            'detractor_webhook_secret' => 'segredo-123',
        ])
        ->assertRedirect(route('webhooks.edit'));

    expect($organization->fresh())
        ->detractor_webhook_url->toBe('https://hooks.paodemel.com.br/nps')
        ->detractor_webhook_secret->toBe('segredo-123');

    // Leaving secret blank preserves existing secret.
    $this->actingAs($admin)
        ->patch(route('webhooks.update'), [
            'detractor_webhook_url' => 'https://hooks.paodemel.com.br/nps-v2',
            'detractor_webhook_secret' => '',
        ])
        ->assertRedirect(route('webhooks.edit'));

    expect($organization->fresh())
        ->detractor_webhook_url->toBe('https://hooks.paodemel.com.br/nps-v2')
        ->detractor_webhook_secret->toBe('segredo-123');

    // Checking clear_secret removes it.
    $this->actingAs($admin)
        ->patch(route('webhooks.update'), [
            'detractor_webhook_url' => 'https://hooks.paodemel.com.br/nps-v2',
            'clear_secret' => true,
        ])
        ->assertRedirect(route('webhooks.edit'));

    expect($organization->fresh()?->detractor_webhook_secret)->toBeNull();
});

test('admin can send a signed test webhook ping', function () {
    Http::fake([
        'https://hooks.paodemel.com.br/*' => Http::response(['ok' => true], 200),
    ]);

    $organization = Organization::factory()->create([
        'detractor_webhook_url' => 'https://hooks.paodemel.com.br/nps',
        'detractor_webhook_secret' => 'chave-teste',
    ]);
    $admin = User::factory()->for($organization)->create();

    $this->actingAs($admin)
        ->post(route('webhooks.test'))
        ->assertRedirect(route('webhooks.edit'));

    Http::assertSent(function (HttpRequest $request): bool {
        $expectedSignature = hash_hmac('sha256', $request->body(), 'chave-teste');

        return $request->url() === 'https://hooks.paodemel.com.br/nps'
            && $request->header('X-Recomenda-Event')[0] === 'webhook.test'
            && $request->header('X-Recomenda-Signature')[0] === $expectedSignature;
    });
});

test('attendants cannot access webhook settings', function () {
    $attendant = User::factory()->attendant('JUL')->create();

    $this->actingAs($attendant)->get(route('webhooks.edit'))->assertForbidden();
    $this->actingAs($attendant)->patch(route('webhooks.update'), [
        'detractor_webhook_url' => 'https://hooks.paodemel.com.br/nps',
    ])->assertForbidden();
    $this->actingAs($attendant)->post(route('webhooks.test'))->assertForbidden();
});
