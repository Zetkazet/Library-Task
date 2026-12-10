<?php

namespace Database\Seeders;

use App\Models\Publisher;
use Illuminate\Database\Seeder;

class PublisherSeeder extends Seeder
{
    public function run(): void
    {
        $publishers = [
            ['name' => 'Pelangi Books', 'description' => 'Family-friendly titles and children classics since 1985.', 'established_year' => 1985],
            ['name' => 'Fajar Baru Press', 'description' => 'Independent publisher focused on contemporary Indonesian fiction.', 'established_year' => 1998],
            ['name' => 'Cendrawasih Publishing', 'description' => 'Regional literature, travel and nature writing.', 'established_year' => 2003],
            ['name' => 'Bumi Aksara Utama', 'description' => 'Academic and reference publishing house.', 'established_year' => 1972],
            ['name' => 'Nova Media Nusantara', 'description' => 'Digital-first publisher of genre fiction and sci-fi.', 'established_year' => 2011],
            ['name' => 'Merah Putih Books', 'description' => 'History, biography and essays.', 'established_year' => 1990],
        ];

        foreach ($publishers as $publisher) {
            Publisher::firstOrCreate(['name' => $publisher['name']], $publisher);
        }
    }
}
