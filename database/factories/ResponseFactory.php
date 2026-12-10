<?php

namespace Database\Factories;

use App\Models\Collector;
use App\Models\Response;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Response>
 */
class ResponseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'collector_id' => Collector::factory(),
            'attendant_id' => null,
            'score' => fake()->numberBetween(0, 10),
            'comment' => null,
        ];
    }
}
