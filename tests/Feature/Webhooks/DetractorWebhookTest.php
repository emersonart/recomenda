<?php

use App\Jobs\SendDetractorWebhook;
use App\Models\Collector;
use App\Models\Organization;
use App\Models\Response;
use App\Models\User;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

test('dispatches detractor webhook job only when score is 6 or lower and url is configured', function () {
    Queue::fake();

    $organization = Organization::factory()->create([
        'detractor_webhook_url' => 'https://hooks.paodemel.com.br/nps',
    ]);
    $collector = Collector::factory()->for($organization)->create();

    $detractor = Response::factory()->create([
        'collector_id' => $collector->id,
        'score' => 6,
    ]);

    Response::factory()->create([
        'collector_id' => $collector->id,
        'score' => 7,
    ]);

    Response::factory()->create([
        'collector_id' => $collector->id,
        'score' => 10,
    ]);

    Queue::assertPushed(SendDetractorWebhook::class, 1);
    Queue::assertPushed(SendDetractorWebhook::class, fn (SendDetractorWebhook $job): bool => $job->responseId === $detractor->id);
});

test('does not dispatch webhook job when organization has no webhook url', function () {
    Queue::fake();

    $organization = Organization::factory()->create(['detractor_webhook_url' => null]);
    $collector = Collector::factory()->for($organization)->create();

    Response::factory()->create([
        'collector_id' => $collector->id,
        'score' => 2,
    ]);

    Queue::assertNothingPushed();
});

test('webhook job sends expected payload and valid hmac signature', function () {
    Http::fake([
        'https://hooks.paodemel.com.br/*' => Http::response(['ok' => true], 200),
    ]);

    $secret = 'segredo-super-forte';
    $organization = Organization::factory()->create([
        'name' => 'Padaria Pão de Mel',
        'detractor_webhook_url' => 'https://hooks.paodemel.com.br/nps',
        'detractor_webhook_secret' => $secret,
    ]);

    $collector = Collector::factory()->for($organization)->create(['name' => 'Balcão Principal']);
    $attendant = User::factory()->for($organization)->attendant('JUL')->create(['name' => 'Juliana Costa']);

    $response = Response::factory()->create([
        'collector_id' => $collector->id,
        'attendant_id' => $attendant->id,
        'score' => 4,
        'comment' => 'Pão francês acabou cedo.',
        'source' => 'kiosk',
    ]);

    (new SendDetractorWebhook($response->id))->handle();

    Http::assertSent(function (HttpRequest $request) use ($secret, $response): bool {
        $expectedSignature = hash_hmac('sha256', $request->body(), $secret);
        $data = json_decode($request->body(), true);

        return $request->url() === 'https://hooks.paodemel.com.br/nps'
            && $request->header('X-Recomenda-Event')[0] === 'response.detractor'
            && $request->header('X-Recomenda-Signature')[0] === $expectedSignature
            && $data['event'] === 'response.detractor'
            && $data['organization']['name'] === 'Padaria Pão de Mel'
            && $data['collector']['name'] === 'Balcão Principal'
            && $data['attendant']['code'] === 'JUL'
            && $data['response']['id'] === $response->id
            && $data['response']['score'] === 4
            && $data['response']['source'] === 'kiosk';
    });
});
