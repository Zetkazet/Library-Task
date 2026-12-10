<?php

namespace Tests\Feature;

use Tests\TestCase;

class PageTest extends TestCase
{
    public function test_root_redirects_to_books(): void
    {
        $this->get('/')->assertRedirect('/books');
    }

    public function test_pages_render(): void
    {
        foreach (['/login', '/register', '/books', '/authors', '/publishers'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_pages_carry_api_config_and_assets(): void
    {
        $this->get('/books')
            ->assertSee('window.APP_CONFIG')
            ->assertSee('bootstrap')
            ->assertSee('/js/books.js');

        $this->get('/login')
            ->assertSee('/js/auth.js')
            ->assertSee('login-form');
    }
}
