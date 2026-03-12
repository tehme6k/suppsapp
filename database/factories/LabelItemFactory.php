<?php

namespace Database\Factories;

use App\Models\LabelItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LabelItem>
 */
class LabelItemFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<LabelItem>
     */
    protected $model = LabelItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => strtoupper(fake()->bothify('LBL-####')),
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'current_quantity' => fake()->numberBetween(0, 5000),
            'low_stock_threshold' => fake()->optional()->numberBetween(0, 2000),
            'is_active' => true,
        ];
    }
}
