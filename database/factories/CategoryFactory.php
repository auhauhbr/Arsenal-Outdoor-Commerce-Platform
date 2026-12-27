<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => ['en' => fake()->word()], 'description' => ['en' => fake()->sentence()], 'slug' => fake()->unique()->uuid(), 'image' => '/images/departments/camping.webp'];
    }
}
