<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthorTest extends TestCase
{
    use RefreshDatabase;

    private function actingUser(): string
    {
        return (string) JWTAuth::fromUser(User::factory()->create());
    }

    public function test_crud_flow(): void
    {
        $token = $this->actingUser();

        $id = $this->withToken($token)->postJson('/api/authors', [
            'name' => 'Test Author',
            'email' => 'test.author@example.com',
            'bio' => 'About the author.',
            'birth_date' => '1980-05-05',
        ])->assertStatus(201)->json('data.id');

        $this->assertDatabaseHas('authors', ['id' => $id, 'email' => 'test.author@example.com']);

        $this->withToken($token)->putJson("/api/authors/{$id}", [
            'name' => 'Test Author Jr.',
            'email' => 'test.author@example.com',
        ])->assertStatus(200)->assertJsonPath('data.name', 'Test Author Jr.');

        $this->withToken($token)->deleteJson("/api/authors/{$id}")->assertStatus(200);
        $this->assertDatabaseMissing('authors', ['id' => $id]);
    }

    public function test_email_must_be_unique_and_valid(): void
    {
        Author::factory()->create(['email' => 'dup@example.com']);

        $this->withToken($this->actingUser())
            ->postJson('/api/authors', ['name' => 'Someone', 'email' => 'dup@example.com'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->withToken($this->actingUser())
            ->postJson('/api/authors', ['name' => 'Someone', 'email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_search_matches_name_or_email(): void
    {
        Author::factory()->create(['name' => 'Grumpy Old Man', 'email' => 'grumpy@example.com']);
        Author::factory()->create(['name' => 'Someone Else', 'email' => 'else@example.com']);

        $this->withToken($this->actingUser())
            ->getJson('/api/authors?q=grumpy@example.com')
            ->assertJsonCount(1, 'data');
    }

    public function test_show_includes_books_count(): void
    {
        $author = Author::factory()->create();
        \App\Models\Book::factory(3)->create(['author_id' => $author->id]);

        $this->withToken($this->actingUser())
            ->getJson("/api/authors/{$author->id}")
            ->assertJsonPath('data.books_count', 3);
    }
}
