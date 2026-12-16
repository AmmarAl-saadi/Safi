<?php

namespace Database\Factories;

use App\Enums\TransactionStatus;
use App\Models\Party;
use App\Models\Purchase;
use Illuminate\Database\Eloquent\Factories\Factory;

class PurchaseFactory extends Factory
{
    protected $model = Purchase::class;

    public function definition(): array
    {
        return [
            'item' => fake()->randomElement(['iPhone 15 Pro', 'MacBook Air M2', 'PlayStation 5', 'iPad Pro 11"', 'AirPods Pro 2', 'Dell XPS 13', 'Samsung Galaxy S24']),
            'price' => fake()->randomFloat(3, 100, 1200),
            'from_party_id' => Party::factory(),
            'status' => fake()->randomElement([TransactionStatus::DONE, TransactionStatus::PENDING]),
            'date' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
