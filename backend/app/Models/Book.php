<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'isbn', 'synopsis', 'published_year', 'price', 'author_id', 'publisher_id'])]
class Book extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'published_year' => 'integer',
            'price' => 'decimal:2',
        ];
    }

    /** A book belongs to exactly one author. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    /** A book belongs to exactly one publisher. */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }
}
