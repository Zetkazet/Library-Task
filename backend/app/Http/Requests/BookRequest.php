<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $book = $this->route('book');

        return [
            'title' => ['required', 'string', 'max:200'],
            'isbn' => [
                'required', 'string', 'max:20',
                'unique:books,isbn,'.(int) ($book->id ?? 0),
            ],
            'synopsis' => ['nullable', 'string', 'max:10000'],
            'published_year' => ['nullable', 'integer', 'min:1000', 'max:'.(now()->year + 1)],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'author_id' => ['required', 'integer', 'exists:authors,id'],
            'publisher_id' => ['required', 'integer', 'exists:publishers,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'isbn.unique' => 'A book with this ISBN already exists.',
            'author_id.exists' => 'The selected author does not exist.',
            'publisher_id.exists' => 'The selected publisher does not exist.',
        ];
    }
}
