<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            ['title' => 'Rumah Semangka', 'isbn' => '9786021111011', 'year' => 2015, 'price' => 89000, 'author' => 'andira@example.com', 'publisher' => 'Pelangi Books', 'synopsis' => 'A family replants its life after a move to the coast.'],
            ['title' => 'Musim Hujan di Jakarta', 'isbn' => '9786021111028', 'year' => 2018, 'price' => 95000, 'author' => 'andira@example.com', 'publisher' => 'Fajar Baru Press', 'synopsis' => 'Stories of the city during the long rains.'],
            ['title' => 'Pulang ke Kutub', 'isbn' => '9786021111035', 'year' => 2020, 'price' => 102000, 'author' => 'bima@example.com', 'publisher' => 'Cendrawasih Publishing', 'synopsis' => 'A travelogue about the far north.'],
            ['title' => 'Laut sebagai Buku Harian', 'isbn' => '9786021111042', 'year' => 2012, 'price' => 78000, 'author' => 'bima@example.com', 'publisher' => 'Bumi Aksara Utama', 'synopsis' => 'Essays from a year aboard a fishing boat.'],
            ['title' => 'Kopi dan Kekal', 'isbn' => '9786021111059', 'year' => 2019, 'price' => 85000, 'author' => 'citra@example.com', 'publisher' => 'Nova Media Nusantara', 'synopsis' => 'Poems about small mornings.'],
            ['title' => 'Peta yang Hilang', 'isbn' => '9786021111066', 'year' => 2021, 'price' => 99000, 'author' => 'citra@example.com', 'publisher' => 'Merah Putih Books', 'synopsis' => 'A cartographer chases a map that keeps slipping away.'],
            ['title' => 'Nyanteri Bayang', 'isbn' => '9786021111073', 'year' => 2009, 'price' => 70000, 'author' => 'damar@example.com', 'publisher' => 'Pelangi Books', 'synopsis' => 'Rural life told in twelve interlocking stories.'],
            ['title' => 'Api dan Angin', 'isbn' => '9786021111080', 'year' => 2013, 'price' => 82000, 'author' => 'damar@example.com', 'publisher' => 'Fajar Baru Press', 'synopsis' => 'Two villages, one drought, and the wind between them.'],
            ['title' => 'Surat dari Bali', 'isbn' => '9786021111097', 'year' => 2016, 'price' => 91000, 'author' => 'erta@example.com', 'publisher' => 'Cendrawasih Publishing', 'synopsis' => 'Letters home from a slow year on the island.'],
            ['title' => 'Gadis dan Perpustakaan', 'isbn' => '9786021111103', 'year' => 2022, 'price' => 105000, 'author' => 'erta@example.com', 'publisher' => 'Nova Media Nusantara', 'synopsis' => 'A librarian keeps secrets between the shelves.'],
            ['title' => 'Kode Rimba', 'isbn' => '9786021111110', 'year' => 2017, 'price' => 88000, 'author' => 'fadhil@example.com', 'publisher' => 'Bumi Aksara Utama', 'synopsis' => 'A jungle thriller with a cipher at its heart.'],
            ['title' => 'Besok di Langit', 'isbn' => '9786021111127', 'year' => 2023, 'price' => 112000, 'author' => 'fadhil@example.com', 'publisher' => 'Merah Putih Books', 'synopsis' => 'Colonists read the weather like scripture.'],
            ['title' => 'Tanah Lempuyang', 'isbn' => '9786021111134', 'year' => 2014, 'price' => 76000, 'author' => 'andira@example.com', 'publisher' => 'Nova Media Nusantara', 'synopsis' => 'A harvest family reckons with old debts.'],
            ['title' => 'Sepatu Tua Pak Pos', 'isbn' => '9786021111141', 'year' => 2011, 'price' => 68000, 'author' => 'bima@example.com', 'publisher' => 'Pelangi Books', 'synopsis' => 'The last mail route in the district.'],
            ['title' => 'Jendela Jakarta', 'isbn' => '9786021111158', 'year' => 2020, 'price' => 93000, 'author' => 'citra@example.com', 'publisher' => 'Fajar Baru Press', 'synopsis' => 'Essays from twelve apartment windows.'],
            ['title' => 'Bisikan Hutan Mangrove', 'isbn' => '9786021111165', 'year' => 2018, 'price' => 87000, 'author' => 'damar@example.com', 'publisher' => 'Cendrawasih Publishing', 'synopsis' => 'A coastal village and the forest that guards it.'],
            ['title' => 'Merakit Musim', 'isbn' => '9786021111172', 'year' => 2021, 'price' => 96000, 'author' => 'erta@example.com', 'publisher' => 'Bumi Aksara Utama', 'synopsis' => 'A year of seasons stitched into one narrative.'],
            ['title' => 'Puisi untuk Kapal', 'isbn' => '9786021111189', 'year' => 2024, 'price' => 99000, 'author' => 'fadhil@example.com', 'publisher' => 'Pelangi Books', 'synopsis' => 'Poems written aboard a supply ship.'],
            ['title' => 'Di Bawah Langit yang Sama', 'isbn' => '9786021111196', 'year' => 2016, 'price' => null, 'author' => 'andira@example.com', 'publisher' => 'Merah Putih Books', 'synopsis' => 'Three generations under one roof and one sky.'],
            ['title' => 'Catatan seorang Tukang Kebun', 'isbn' => '9786021111202', 'year' => null, 'price' => 79000, 'author' => 'bima@example.com', 'publisher' => 'Nova Media Nusantara', 'synopsis' => 'A gardener keeps notes on everything that grows.'],
        ];

        foreach ($books as $book) {
            Book::firstOrCreate(
                ['isbn' => $book['isbn']],
                [
                    'title' => $book['title'],
                    'synopsis' => $book['synopsis'],
                    'published_year' => $book['year'],
                    'price' => $book['price'],
                    'author_id' => Author::where('email', $book['author'])->value('id'),
                    'publisher_id' => Publisher::where('name', $book['publisher'])->value('id'),
                ],
            );
        }
    }
}
