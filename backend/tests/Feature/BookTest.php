<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class BookTest extends TestCase
{
    use RefreshDatabase;

    private function actingUser(): string
    {
        return (string) JWTAuth::fromUser(User::factory()->create());
    }

    public function test_crud_flow_with_relations(): void
    {
        $token = $this->actingUser();
        $author = Author::factory()->create();
        $publisher = Publisher::factory()->create();

        $id = $this->withToken($token)->postJson('/api/books', [
            'title' => 'Test Book',
            'isbn' => '9781234567890',
            'published_year' => 2023,
            'price' => 99000,
            'author_id' => $author->id,
            'publisher_id' => $publisher->id,
        ])->assertStatus(201)->assertJsonStructure([
            'data' => ['id', 'title', 'isbn', 'author' => ['name'], 'publisher' => ['name']],
        ])->json('data.id');

        $this->withToken($token)->getJson("/api/books/{$id}")
            ->assertStatus(200)
            ->assertJsonPath('data.author.name', $author->name)
            ->assertJsonPath('data.publisher.name', $publisher->name);

        $this->withToken($token)->putJson("/api/books/{$id}", [
            'title' => 'Test Book Revised',
            'isbn' => '9781234567890',
            'author_id' => $author->id,
            'publisher_id' => $publisher->id,
        ])->assertStatus(200)->assertJsonPath('data.title', 'Test Book Revised');

        $this->withToken($token)->deleteJson("/api/books/{$id}")->assertStatus(200);
    }

    public function test_filters_by_author_and_publisher(): void
    {
        $author = Author::factory()->create();
        $other = Author::factory()->create();
        $publisher = Publisher::factory()->create();

        Book::factory(2)->create(['author_id' => $author->id, 'publisher_id' => $publisher->id]);
        Book::factory(3)->create(['author_id' => $other->id, 'publisher_id' => $publisher->id]);

        $this->withToken($this->actingUser())
            ->getJson("/api/books?author_id={$author->id}")
            ->assertJsonPath('meta.total', 2);

        $this->withToken($this->actingUser())
            ->getJson("/api/books?publisher_id={$publisher->id}")
            ->assertJsonPath('meta.total', 5);
    }

    public function test_sorts_by_price(): void
    {
        $author = Author::factory()->create();
        $publisher = Publisher::factory()->create();

        Book::factory()->create(['author_id' => $author->id, 'publisher_id' => $publisher->id, 'price' => 50000]);
        Book::factory()->create(['author_id' => $author->id, 'publisher_id' => $publisher->id, 'price' => 10000]);

        $prices = $this->withToken($this->actingUser())
            ->getJson('/api/books?sort_by=price&sort_dir=asc')
            ->json('data.*.price');

        $this->assertEquals(['10000.00', '50000.00'], array_map('strval', $prices));
    }

    public function test_requires_existing_author_and_publisher(): void
    {
        $this->withToken($this->actingUser())
            ->postJson('/api/books', [
                'title' => 'Orphan Book',
                'isbn' => '9780000000001',
                'author_id' => 9999,
                'publisher_id' => 9999,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['author_id', 'publisher_id']);
    }

    public function test_isbn_must_be_unique(): void
    {
        $author = Author::factory()->create();
        $publisher = Publisher::factory()->create();
        Book::factory()->create([
            'isbn' => '9780000000002',
            'author_id' => $author->id,
            'publisher_id' => $publisher->id,
        ]);

        $this->withToken($this->actingUser())
            ->postJson('/api/books', [
                'title' => 'Clashing ISBN',
                'isbn' => '9780000000002',
                'author_id' => $author->id,
                'publisher_id' => $publisher->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('isbn');
    }
}
