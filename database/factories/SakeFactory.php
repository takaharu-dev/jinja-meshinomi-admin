<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Prefecture;
use App\Models\Sake;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sake>
 */
class SakeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'prefecture_id' => Prefecture::factory(),
            'name' => fake()->unique()->lastName().'正宗',
            'brewery' => fake()->lastName().'酒造',
            'municipality' => fake()->city(),
        ];
    }
}
