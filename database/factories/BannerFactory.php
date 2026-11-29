<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'image_desktop' => '/placeholder/banner/0f766e/desktop.svg',
            'image_mobile' => '/placeholder/banner/0f766e/mobile.svg',
            'url' => '/ofertas',
            'is_active' => true,
        ];
    }
}
