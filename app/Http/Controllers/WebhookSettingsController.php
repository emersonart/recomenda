<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateOrganizationWebhookRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Throwable;

class WebhookSettingsController extends Controller
{
    public function edit(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Organization $organization */
        $organization = $user->organization;

        return Inertia::render('webhooks/Edit', [
            'detractor_webhook_url' => $organization->detractor_webhook_url,
            'has_secret' => ! empty($organization->detractor_webhook_secret),
        ]);
    }

    public function update(UpdateOrganizationWebhookRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Organization $organization */
        $organization = $user->organization;

        $validated = $request->validated();
        $data = [
            'detractor_webhook_url' => $validated['detractor_webhook_url'] ?? null,
        ];

        if ($request->boolean('clear_secret')) {
            $data['detractor_webhook_secret'] = null;
        } elseif (! empty($validated['detractor_webhook_secret'])) {
            $data['detractor_webhook_secret'] = $validated['detractor_webhook_secret'];
        }

        $organization->update($data);

        return to_route('webhooks.edit')->with('toast', [
            'type' => 'success',
            'message' => 'Configurações de webhook salvas.',
        ]);
    }

    public function test(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Organization $organization */
        $organization = $user->organization;

        $url = $organization->detractor_webhook_url;

        if (empty($url)) {
            return to_route('webhooks.edit')->with('toast', [
                'type' => 'error',
                'message' => 'Configure e salve uma URL antes de enviar um teste.',
            ]);
        }

        $json = json_encode([
            'event' => 'webhook.test',
            'occurred_at' => now()->toIso8601String(),
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
            ],
        ], JSON_THROW_ON_ERROR);

        $headers = [
            'X-Recomenda-Event' => 'webhook.test',
        ];

        $secret = $organization->detractor_webhook_secret;

        if (! empty($secret)) {
            $headers['X-Recomenda-Signature'] = hash_hmac('sha256', $json, $secret);
        }

        try {
            Http::timeout(5)
                ->withHeaders($headers)
                ->withBody($json, 'application/json')
                ->post($url)
                ->throw();
        } catch (Throwable) {
            return to_route('webhooks.edit')->with('toast', [
                'type' => 'error',
                'message' => 'Não foi possível entregar o webhook de teste.',
            ]);
        }

        return to_route('webhooks.edit')->with('toast', [
            'type' => 'success',
            'message' => 'Webhook de teste enviado com sucesso.',
        ]);
    }
}
