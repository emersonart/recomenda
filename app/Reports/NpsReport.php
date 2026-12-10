<?php

namespace App\Reports;

use App\Models\Organization;
use App\Support\NpsScore;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final readonly class NpsReport
{
    public function __construct(
        private Organization $organization,
        private CarbonInterface $from,
        private CarbonInterface $to,
        private ?int $collectorId = null,
        private ?int $attendantId = null,
    ) {}

    public function summary(): NpsScore
    {
        $row = $this->baseQuery()
            ->select($this->aggregateSelects())
            ->first();

        if ($row === null) {
            return new NpsScore;
        }

        return $this->toNpsScore($row);
    }

    /**
     * @return list<array{
     *     period: string,
     *     score: int|null,
     *     total: int,
     *     promoters: int,
     *     passives: int,
     *     detractors: int,
     * }>
     */
    public function series(): array
    {
        $rows = $this->baseQuery()
            ->select([
                DB::raw('DATE(responses.created_at) as day'),
                ...$this->aggregateSelects(),
            ])
            ->groupBy(DB::raw('DATE(responses.created_at)'))
            ->orderBy('day')
            ->get();

        $days = (int) $this->from->copy()->startOfDay()->diffInDays($this->to->copy()->startOfDay()) + 1;

        /** @var array<string, array{promoters: int, passives: int, detractors: int}> $buckets */
        $buckets = [];

        foreach ($rows as $row) {
            /** @var object{day: string, promoters: int|string|null, passives: int|string|null, detractors: int|string|null} $row */
            $period = $this->bucketPeriod((string) $row->day, $days);

            if (! isset($buckets[$period])) {
                $buckets[$period] = ['promoters' => 0, 'passives' => 0, 'detractors' => 0];
            }

            $buckets[$period]['promoters'] += (int) ($row->promoters ?? 0);
            $buckets[$period]['passives'] += (int) ($row->passives ?? 0);
            $buckets[$period]['detractors'] += (int) ($row->detractors ?? 0);
        }

        $series = [];

        foreach ($buckets as $period => $counts) {
            $nps = new NpsScore(
                promoters: $counts['promoters'],
                passives: $counts['passives'],
                detractors: $counts['detractors'],
            );

            $series[] = [
                'period' => $period,
                'score' => $nps->score(),
                'total' => $nps->total(),
                'promoters' => $nps->promoters,
                'passives' => $nps->passives,
                'detractors' => $nps->detractors,
            ];
        }

        return $series;
    }

    /**
     * @return list<array{
     *     id: int,
     *     name: string,
     *     score: int|null,
     *     total: int,
     *     promoters: int,
     *     passives: int,
     *     detractors: int,
     *     promoters_percentage: float,
     *     passives_percentage: float,
     *     detractors_percentage: float,
     * }>
     */
    public function byCollector(): array
    {
        $rows = $this->baseQuery()
            ->select([
                'collectors.id',
                'collectors.name',
                ...$this->aggregateSelects(),
            ])
            ->groupBy('collectors.id', 'collectors.name')
            ->orderByRaw('COUNT(responses.id) DESC')
            ->get();

        $results = [];

        foreach ($rows as $row) {
            /** @var object{id: int|string, name: string, promoters: int|string|null, passives: int|string|null, detractors: int|string|null} $row */
            $results[] = [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                ...$this->toNpsScore($row)->toArray(),
            ];
        }

        return $results;
    }

    /**
     * @return list<array{
     *     id: int,
     *     name: string,
     *     code: string|null,
     *     score: int|null,
     *     total: int,
     *     promoters: int,
     *     passives: int,
     *     detractors: int,
     *     promoters_percentage: float,
     *     passives_percentage: float,
     *     detractors_percentage: float,
     * }>
     */
    public function byAttendant(): array
    {
        $rows = $this->baseQuery()
            ->join('users', 'users.id', '=', 'responses.attendant_id')
            ->whereNotNull('responses.attendant_id')
            ->select([
                'users.id',
                'users.name',
                'users.code',
                ...$this->aggregateSelects(),
            ])
            ->groupBy('users.id', 'users.name', 'users.code')
            ->orderByRaw('COUNT(responses.id) DESC')
            ->get();

        $results = [];

        foreach ($rows as $row) {
            /** @var object{id: int|string, name: string, code: string|null, promoters: int|string|null, passives: int|string|null, detractors: int|string|null} $row */
            $results[] = [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'code' => $row->code !== null ? (string) $row->code : null,
                ...$this->toNpsScore($row)->toArray(),
            ];
        }

        return $results;
    }

    private function baseQuery(): Builder
    {
        return DB::table('responses')
            ->join('collectors', 'collectors.id', '=', 'responses.collector_id')
            ->where('collectors.organization_id', $this->organization->id)
            ->whereBetween('responses.created_at', [
                $this->from->copy()->startOfDay(),
                $this->to->copy()->endOfDay(),
            ])
            ->when(
                $this->collectorId !== null,
                fn (Builder $query) => $query->where('responses.collector_id', $this->collectorId),
            )
            ->when(
                $this->attendantId !== null,
                fn (Builder $query) => $query->where('responses.attendant_id', $this->attendantId),
            );
    }

    /**
     * @return list<Expression>
     */
    private function aggregateSelects(): array
    {
        return [
            DB::raw('SUM(CASE WHEN responses.score >= 9 THEN 1 ELSE 0 END) as promoters'),
            DB::raw('SUM(CASE WHEN responses.score BETWEEN 7 AND 8 THEN 1 ELSE 0 END) as passives'),
            DB::raw('SUM(CASE WHEN responses.score <= 6 THEN 1 ELSE 0 END) as detractors'),
        ];
    }

    private function toNpsScore(object $row): NpsScore
    {
        /** @var object{promoters?: int|string|null, passives?: int|string|null, detractors?: int|string|null} $row */
        return new NpsScore(
            promoters: (int) ($row->promoters ?? 0),
            passives: (int) ($row->passives ?? 0),
            detractors: (int) ($row->detractors ?? 0),
        );
    }

    private function bucketPeriod(string $day, int $rangeDays): string
    {
        if ($rangeDays <= 31) {
            return $day;
        }

        $date = CarbonImmutable::parse($day);

        if ($rangeDays <= 180) {
            return $date->startOfWeek(CarbonInterface::MONDAY)->toDateString();
        }

        return $date->format('Y-m');
    }
}
