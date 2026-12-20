<?php

namespace Database\Factories;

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
        return [
            'stock_quantity' => 100,
            'stock_code' => 'SP-'.Str::upper(Str::random(8)),
            'name' => fake()->words(3, true),
            'unit_price' => fake()->randomElement(['15000.00', '20000.00', '25000.50', '39000.00', '55000.00']),
            'is_active' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
