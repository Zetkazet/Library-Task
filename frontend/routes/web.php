<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Thin Blade pages; all data is fetched client-side from the Catalog API
| (see public/js/api.js). Auth state lives in localStorage as a JWT.
|
*/

Route::get('/', fn () => redirect()->route('books.index'));

Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');

Route::view('/books', 'books.index')->name('books.index');
Route::view('/authors', 'authors.index')->name('authors.index');
Route::view('/publishers', 'publishers.index')->name('publishers.index');
