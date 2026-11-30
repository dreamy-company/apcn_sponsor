<?php

namespace Database\Factories;

use App\Models\Pic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pic>
 */
class PicFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '+62812'.fake()->numerify('########'),
        ];
    }
}
