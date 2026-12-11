<?php

namespace App\Jobs;

use App\Models\Collector;
use App\Models\Organization;
use App\Models\Response;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class SendDetractorWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60, 300];

    public function __construct(
        public int $responseId,
    ) {}

    public function handle(): void
    {
        $response = Response::query()
            ->with(['collector.organization', 'attendant'])
            ->find($this->responseId);

        if ($response === null || $response->score > 6) {
            return;
        }

        /** @var Collector|null $collector */
        $collector = $response->collector;

        /** @var Organization|null $organization */
        $organization = $collector?->organization;

        $url = $organization?->detractor_webhook_url;

        if (! $collector || ! $organization || empty($url)) {
            return;
        }

        $json = json_encode([
            'event' => 'response.detractor',
            'occurred_at' => $response->created_at?->toIso8601String() ?? now()->toIso8601String(),
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
            ],
            'collector' => [
                'id' => $collector->id,
                'name' => $collector->name,
                'type' => $collector->type->value,
            ],
            'attendant' => $response->attendant ? [
                'id' => $response->attendant->id,
                'name' => $response->attendant->name,
                'code' => $response->attendant->code,
            ] : null,
            'response' => [
                'id' => $response->id,
                'score' => $response->score,
                'comment' => $response->comment,
                'source' => $response->source,
            ],
        ], JSON_THROW_ON_ERROR);

        $headers = [
            'X-Recomenda-Event' => 'response.detractor',
        ];

        $secret = $organization->detractor_webhook_secret;

        if (! empty($secret)) {
            $headers['X-Recomenda-Signature'] = hash_hmac('sha256', $json, $secret);
        }

        Http::timeout(5)
            ->withHeaders($headers)
            ->withBody($json, 'application/json')
            ->post($url)
            ->throw();
    }
}
