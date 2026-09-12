<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;


class ReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'comment' => $this->faker->realText(150),
            'rating' => $this->faker->numberBetween(1, 5),
        ];
    }

    public function excellent(): static
    {
        return $this->state(fn(array $attributes) => [
            'rating' => 5,
        ]);
    }
}
