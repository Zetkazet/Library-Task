<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class PublisherTest extends TestCase
{
    use RefreshDatabase;

    private function actingUser(): string
    {
        return (string) JWTAuth::fromUser(User::factory()->create());
    }

    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/publishers')->assertStatus(401);
    }

    public function test_index_paginates_filters_and_sorts(): void
    {
        Publisher::factory()->count(15)->create();

        $token = $this->actingUser();

        $this->withToken($token)->getJson('/api/publishers?per_page=5&page=2')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 15)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonCount(5, 'data');

        $target = Publisher::factory()->create(['name' => 'Zebra House']);

        $this->withToken($token)->getJson('/api/publishers?q=zebra')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Zebra House');

        $this->withToken($token)->getJson('/api/publishers?sort_by=name&sort_dir=desc')
            ->assertJsonPath('meta.sort_dir', 'desc');
    }

    public function test_full_crud_flow(): void
    {
        $token = $this->actingUser();

        $id = $this->withToken($token)->postJson('/api/publishers', [
            'name' => 'Test Press',
            'description' => 'A test publisher.',
            'established_year' => 2001,
        ])->assertStatus(201)->json('data.id');

        $this->withToken($token)->getJson("/api/publishers/{$id}")
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Test Press');

        $this->withToken($token)->putJson("/api/publishers/{$id}", [
            'name' => 'Test Press II',
        ])->assertStatus(200)->assertJsonPath('data.name', 'Test Press II');

        $this->withToken($token)->deleteJson("/api/publishers/{$id}")->assertStatus(200);

        $this->withToken($token)->getJson("/api/publishers/{$id}")->assertStatus(404);
    }

    public function test_store_validates_name_uniqueness(): void
    {
        $publisher = Publisher::factory()->create(['name' => 'Unique Press']);

        $this->withToken($this->actingUser())
            ->postJson('/api/publishers', ['name' => 'Unique Press'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_update_ignores_own_name_on_unique_rule(): void
    {
        $publisher = Publisher::factory()->create(['name' => 'Own Name']);

        $this->withToken($this->actingUser())
            ->putJson("/api/publishers/{$publisher->id}", ['name' => 'Own Name'])
            ->assertStatus(200);
    }

    public function test_delete_conflicts_while_referenced_by_books(): void
    {
        $publisher = Publisher::factory()->create();
        $author = Author::factory()->create();
        Book::factory()->create([
            'publisher_id' => $publisher->id,
            'author_id' => $author->id,
        ]);

        $this->withToken($this->actingUser())
            ->deleteJson("/api/publishers/{$publisher->id}")
            ->assertStatus(409)
            ->assertJsonPath('success', false);
    }
}
