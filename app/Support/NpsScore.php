<?php

namespace App\Support;

final readonly class NpsScore
{
    public function __construct(
        public int $promoters = 0,
        public int $passives = 0,
        public int $detractors = 0,
    ) {}

    public function total(): int
    {
        return $this->promoters + $this->passives + $this->detractors;
    }

    public function score(): ?int
    {
        $total = $this->total();

        if ($total === 0) {
            return null;
        }

        return (int) round((($this->promoters - $this->detractors) / $total) * 100);
    }

    public function promotersPercentage(): float
    {
        return $this->percentage($this->promoters);
    }

    public function passivesPercentage(): float
    {
        return $this->percentage($this->passives);
    }

    public function detractorsPercentage(): float
    {
        return $this->percentage($this->detractors);
    }

    /**
     * @return array{
     *     score: int|null,
     *     total: int,
     *     promoters: int,
     *     passives: int,
     *     detractors: int,
     *     promoters_percentage: float,
     *     passives_percentage: float,
     *     detractors_percentage: float,
     * }
     */
    public function toArray(): array
    {
        return [
            'score' => $this->score(),
            'total' => $this->total(),
            'promoters' => $this->promoters,
            'passives' => $this->passives,
            'detractors' => $this->detractors,
            'promoters_percentage' => $this->promotersPercentage(),
            'passives_percentage' => $this->passivesPercentage(),
            'detractors_percentage' => $this->detractorsPercentage(),
        ];
    }

    private function percentage(int $count): float
    {
        $total = $this->total();

        if ($total === 0) {
            return 0.0;
        }

        return round(($count / $total) * 100, 1);
    }
}
