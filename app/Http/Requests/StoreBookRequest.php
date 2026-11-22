<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ការពាររួចហើយដោយ auth:sanctum និង role:admin,librarian
    }

    public function rules(): array
    {
        return [
            'isbn' => ['required', 'string', 'max:32', 'unique:books,isbn'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'published_year' => ['nullable', 'integer', 'min:1000', 'max:' . (date('Y') + 1)],
            'description' => ['nullable', 'string', 'max:5000'],
            'shelf_location' => ['nullable', 'string', 'max:100'],
            'total_copies' => ['required', 'integer', 'min:1', 'max:10000'],
            'available_copies' => ['nullable', 'integer', 'min:0', 'lte:total_copies'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ];
    }
}