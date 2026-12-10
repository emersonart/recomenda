<?php

use App\Models\Collector;
use App\Models\Organization;
use App\Models\Response;
use App\Models\User;
use App\Reports\NpsReport;
use Carbon\CarbonImmutable;

test('computes summary and isolates responses by organization', function () {
    $padaria = Organization::factory()->create(['name' => 'Padaria Pão de Mel']);
    $otherOrg = Organization::factory()->create(['name' => 'Mercado Central']);

    $collector = Collector::factory()->for($padaria)->create();
    $otherCollector = Collector::factory()->for($otherOrg)->create();

    $now = CarbonImmutable::parse('2026-12-10 14:00:00');

    Response::factory()->create(['collector_id' => $collector->id, 'score' => 10, 'created_at' => $now]);
    Response::factory()->create(['collector_id' => $collector->id, 'score' => 9, 'created_at' => $now]);
    Response::factory()->create(['collector_id' => $collector->id, 'score' => 8, 'created_at' => $now]);
    Response::factory()->create(['collector_id' => $collector->id, 'score' => 4, 'created_at' => $now]);

    Response::factory()->create(['collector_id' => $otherCollector->id, 'score' => 0, 'created_at' => $now]);

    $report = new NpsReport($padaria, $now->subDays(7), $now);
    $summary = $report->summary();

    expect($summary->total())->toBe(4)
        ->and($summary->promoters)->toBe(2)
        ->and($summary->passives)->toBe(1)
        ->and($summary->detractors)->toBe(1)
        ->and($summary->score())->toBe(25);
});

test('filters responses by date range, collector and attendant', function () {
    $organization = Organization::factory()->create();
    $balcao = Collector::factory()->for($organization)->create(['name' => 'Balcão']);
    $caixa = Collector::factory()->for($organization)->create(['name' => 'Caixa 2']);

    $juliana = User::factory()->for($organization)->attendant('JUL')->create(['name' => 'Juliana Costa']);
    $marcos = User::factory()->for($organization)->attendant('MAR')->create(['name' => 'Marcos Oliveira']);

    $today = CarbonImmutable::parse('2026-12-10 12:00:00');

    Response::factory()->create(['collector_id' => $balcao->id, 'attendant_id' => $juliana->id, 'score' => 10, 'created_at' => $today]);
    Response::factory()->create(['collector_id' => $balcao->id, 'attendant_id' => $marcos->id, 'score' => 5, 'created_at' => $today]);
    Response::factory()->create(['collector_id' => $caixa->id, 'attendant_id' => $juliana->id, 'score' => 9, 'created_at' => $today]);
    Response::factory()->create(['collector_id' => $balcao->id, 'attendant_id' => $juliana->id, 'score' => 2, 'created_at' => $today->subDays(45)]);

    $byCollector = (new NpsReport($organization, $today->subDays(7), $today, collectorId: $balcao->id))->summary();
    $byAttendant = (new NpsReport($organization, $today->subDays(7), $today, attendantId: $juliana->id))->summary();

    expect($byCollector->total())->toBe(2)
        ->and($byCollector->score())->toBe(0)
        ->and($byAttendant->total())->toBe(2)
        ->and($byAttendant->score())->toBe(100);
});

test('buckets series by day, week and month based on date range length', function () {
    $organization = Organization::factory()->create();
    $collector = Collector::factory()->for($organization)->create();

    $end = CarbonImmutable::parse('2026-12-10 15:00:00');

    Response::factory()->create(['collector_id' => $collector->id, 'score' => 10, 'created_at' => '2026-12-08 10:00:00']);
    Response::factory()->create(['collector_id' => $collector->id, 'score' => 6, 'created_at' => '2026-12-09 10:00:00']);
    Response::factory()->create(['collector_id' => $collector->id, 'score' => 9, 'created_at' => '2026-10-15 10:00:00']);
    Response::factory()->create(['collector_id' => $collector->id, 'score' => 8, 'created_at' => '2026-03-10 10:00:00']);

    $daily = (new NpsReport($organization, $end->subDays(6), $end))->series();
    $weekly = (new NpsReport($organization, $end->subDays(89), $end))->series();
    $monthly = (new NpsReport($organization, $end->subDays(300), $end))->series();

    expect($daily)->toHaveCount(2)
        ->and($daily[0]['period'])->toBe('2026-12-08')
        ->and($daily[0]['score'])->toBe(100)
        ->and($daily[1]['period'])->toBe('2026-12-09')
        ->and($daily[1]['score'])->toBe(-100)
        ->and($weekly)->toHaveCount(2)
        ->and($weekly[0]['period'])->toBe('2026-10-12')
        ->and($weekly[1]['period'])->toBe('2026-12-07')
        ->and($weekly[1]['total'])->toBe(2)
        ->and($monthly)->toHaveCount(3)
        ->and($monthly[0]['period'])->toBe('2026-03');
});

test('breaks down nps by collector and by attendant excluding anonymous responses', function () {
    $organization = Organization::factory()->create();
    $balcao = Collector::factory()->for($organization)->create(['name' => 'Balcão Principal']);
    $caixa = Collector::factory()->for($organization)->create(['name' => 'Caixa 2']);

    $juliana = User::factory()->for($organization)->attendant('JUL')->create(['name' => 'Juliana Costa']);

    $now = CarbonImmutable::parse('2026-12-10 11:00:00');

    Response::factory()->create(['collector_id' => $balcao->id, 'attendant_id' => $juliana->id, 'score' => 10, 'created_at' => $now]);
    Response::factory()->create(['collector_id' => $balcao->id, 'attendant_id' => null, 'score' => 5, 'created_at' => $now]);
    Response::factory()->create(['collector_id' => $caixa->id, 'attendant_id' => $juliana->id, 'score' => 9, 'created_at' => $now]);

    $report = new NpsReport($organization, $now->subDays(7), $now);

    $collectors = $report->byCollector();
    $attendants = $report->byAttendant();

    expect($collectors)->toHaveCount(2)
        ->and($collectors[0]['name'])->toBe('Balcão Principal')
        ->and($collectors[0]['total'])->toBe(2)
        ->and($collectors[0]['score'])->toBe(0)
        ->and($collectors[1]['name'])->toBe('Caixa 2')
        ->and($collectors[1]['score'])->toBe(100)
        ->and($attendants)->toHaveCount(1)
        ->and($attendants[0]['name'])->toBe('Juliana Costa')
        ->and($attendants[0]['code'])->toBe('JUL')
        ->and($attendants[0]['total'])->toBe(2)
        ->and($attendants[0]['score'])->toBe(100);
});
