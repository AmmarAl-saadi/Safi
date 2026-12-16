<?php

namespace Database\Factories;

use App\Enums\TransactionStatus;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

class SaleFactory extends Factory
{
    protected $model = Sale::class;

    public function definition(): array
    {
        return [
            'purchase_id' => Purchase::factory(),
            'price' => fn (array $attributes) => Purchase::find($attributes['purchase_id'])->price * fake()->randomFloat(2, 1.1, 1.5),
            'to_party_id' => Party::factory(),
            'status' => fake()->randomElement([TransactionStatus::DONE, TransactionStatus::PENDING]),
            'date' => fn (array $attributes) => Purchase::find($attributes['purchase_id'])->date->addDays(fake()->numberBetween(1, 30))->format('Y-m-d'),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
