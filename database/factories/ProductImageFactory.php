<?php

namespace Database\Factories;

use App\Models\ProductColor;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImage>
 */
class ProductImageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_color_id' => ProductColor::factory(),
            'path' => '/placeholder/tenis/0f766e/1.svg',
            'alt' => 'Foto do tênis',
            'position' => 0,
        ];
    }
}
