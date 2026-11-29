<?php

namespace Database\Factories;

use App\Models\ProductColor;
use App\Models\Variant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Variant>
 */
class VariantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_color_id' => ProductColor::factory(),
            'size' => (string) fake()->numberBetween(34, 44),
            'sku' => strtoupper(Str::random(12)),
            'stock' => fake()->numberBetween(0, 10),
            'reserved' => 0,
        ];
    }
}
