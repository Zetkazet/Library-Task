<?php

namespace Database\Seeders;

use App\Models\Author;
use Illuminate\Database\Seeder;

class AuthorSeeder extends Seeder
{
    public function run(): void
    {
        $authors = [
            ['name' => 'Andira Putri', 'email' => 'andira@example.com', 'bio' => 'Novelist known for lyrical domestic drama.', 'birth_date' => '1985-04-12'],
            ['name' => 'Bima Sakti', 'email' => 'bima@example.com', 'bio' => 'Travel writer and adventurer.', 'birth_date' => '1978-09-30'],
            ['name' => 'Citra Larasati', 'email' => 'citra@example.com', 'bio' => 'Poet and essayist.', 'birth_date' => '1990-01-22'],
            ['name' => 'Damar Wicaksono', 'email' => 'damar@example.com', 'bio' => 'Writer of literary fiction and rural stories.', 'birth_date' => '1969-06-05'],
            ['name' => 'Erta Kirana', 'email' => 'erta@example.com', 'bio' => 'Debut novelist of 2016, now a bestseller.', 'birth_date' => '1988-11-17'],
            ['name' => 'Fadhil Rahman', 'email' => 'fadhil@example.com', 'bio' => 'Sci-fi and speculative fiction author.', 'birth_date' => '1995-03-08'],
        ];

        foreach ($authors as $author) {
            Author::firstOrCreate(['email' => $author['email']], $author);
        }
    }
}
