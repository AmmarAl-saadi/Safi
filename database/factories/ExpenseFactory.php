<?php

namespace Database\Factories;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    public function definition(): array
    {
        return [
            'title' => fake()->randomElement(['إيجار المحل', 'فاتورة الكهرباء والإنترنت', 'شحن وتوصيل', 'تغليف ومستلزمات', 'صيانة تجهيزات']),
            'amount' => fake()->randomFloat(3, 10, 350),
            'date' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
