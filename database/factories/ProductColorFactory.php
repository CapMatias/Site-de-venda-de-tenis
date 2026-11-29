<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductColor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductColor>
 */
class ProductColorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->randomElement(['Preto', 'Branco', 'Azul', 'Cinza', 'Verde']);

        return [
            'product_id' => Product::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'hex' => fake()->hexColor(),
            'price_cents' => fake()->numberBetween(199, 799) * 100 - 10,
            'sale_price_cents' => null,
            'position' => 0,
        ];
    }
}
