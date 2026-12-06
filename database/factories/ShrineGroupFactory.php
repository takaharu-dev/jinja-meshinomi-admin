<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ShrineGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShrineGroup>
 */
class ShrineGroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(2),
            'name' => fake()->unique()->realText(10),
            'description' => null,
            'sort_order' => 0,
        ];
    }
}
