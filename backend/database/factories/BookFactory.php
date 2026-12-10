<?php

namespace Database\Factories;

use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    protected $model = Book::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->unique()->sentence(3),
            'isbn' => (string) $this->faker->unique()->numberBetween(9_780_000_000_000, 9_789_999_999_999),
            'synopsis' => $this->faker->paragraph(),
            'published_year' => $this->faker->numberBetween(1990, 2025),
            'price' => $this->faker->numberBetween(30_000, 150_000),
            'author_id' => Author::factory(),
            'publisher_id' => Publisher::factory(),
        ];
    }
}
