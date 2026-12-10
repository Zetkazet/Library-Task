<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublisherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $publisher = $this->route('publisher');

        return [
            'name' => [
                'required', 'string', 'max:150',
                'unique:publishers,name,'.(int) ($publisher->id ?? 0),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'established_year' => ['nullable', 'integer', 'min:1000', 'max:'.(now()->year + 1)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'A publisher with this name already exists.',
        ];
    }
}
