<?php

namespace Database\Factories;

use App\Enums\AttendantMode;
use App\Enums\CollectorType;
use App\Models\Collector;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Collector>
 */
class CollectorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => 'Balcão Principal',
            'type' => CollectorType::Kiosk,
            'question' => 'De 0 a 10, o quanto você recomendaria nosso atendimento?',
            'color' => '#18181b',
            'attendant_mode' => AttendantMode::Ask,
            'fixed_attendant_id' => null,
            'token' => Str::random(32),
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'active' => false,
        ]);
    }
}
