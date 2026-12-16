<?php

namespace Database\Factories;

use App\Models\Income;
use Illuminate\Database\Eloquent\Factories\Factory;

class IncomeFactory extends Factory
{
    protected $model = Income::class;

    public function definition(): array
    {
        return [
            'title' => fake()->randomElement(['خدمات استشارية فنية', 'عمولة وساطة تجارية', 'عائد استثماري', 'إيراد صيانة أجهزة']),
            'amount' => fake()->randomFloat(3, 50, 400),
            'date' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
