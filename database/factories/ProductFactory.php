<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return ['brand_id' => Brand::factory(), 'category_id' => Category::factory(), 'sku' => fake()->unique()->uuid(), 'slug' => fake()->unique()->uuid(), 'name' => ['en' => fake()->words(3, true)], 'description' => ['en' => fake()->sentence()], 'price_cents' => fake()->numberBetween(100, 100000)];
    }

    public function published(): static
    {
        return $this->afterCreating(function (Product $product) {
            $product->images()->create(['path' => '/images/gear/boot.webp', 'position' => 0, 'alt' => $product->name]);
            $product->publish();
        });
    }
}
