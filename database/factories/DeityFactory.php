<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Deity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deity>
 */
class DeityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->realText(12),
            'kana' => null,
        ];
    }
}
