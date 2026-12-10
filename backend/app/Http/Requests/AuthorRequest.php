<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuthorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $author = $this->route('author');

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required', 'string', 'email', 'max:150',
                'unique:authors,email,'.(int) ($author->id ?? 0),
            ],
            'bio' => ['nullable', 'string', 'max:5000'],
            'birth_date' => ['nullable', 'date', 'before:'.now()->addDay()->toDateString()],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'An author with this email already exists.',
            'birth_date.before' => 'The birth date must be in the past.',
        ];
    }
}
