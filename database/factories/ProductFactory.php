<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Tênis '.ucfirst(fake()->unique()->words(2, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'reference' => strtoupper(Str::random(8)),
            'description' => fake()->paragraphs(2, true),
            'brand_id' => Brand::factory(),
            'category_id' => Category::factory(),
            'gender' => fake()->randomElement(Gender::cases()),
            'specs' => ['Cabedal' => 'Tecido respirável', 'Solado' => 'Borracha'],
            'is_active' => true,
            'launched_at' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}
