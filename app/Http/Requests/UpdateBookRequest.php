<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['isbn' => preg_replace('/[\s-]/', '', (string) $this->input('isbn'))]);
    }

    public function rules(): array
    {
        $bookParam = $this->route('book');
        $bookId = is_object($bookParam) ? $bookParam->id : $bookParam;

        return [
            'isbn' => ['required', 'digits:13', Rule::unique('books', 'isbn')->ignore($bookId)],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'language' => ['nullable', 'string', 'max:30'],
            'pages' => ['nullable', 'integer', 'min:1', 'max:30000'],
            'edition' => ['nullable', 'string', 'max:30'],
            'is_borrowable' => ['nullable', 'boolean'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'published_year' => ['nullable', 'integer', 'min:1000', 'max:' . (date('Y') + 1)],
            'description' => ['nullable', 'string', 'max:5000'],
            'shelf_location' => ['nullable', 'string', 'max:100'],
            'total_copies' => ['required', 'integer', 'min:1', 'max:10000'],
            'available_copies' => ['required', 'integer', 'min:0', 'lte:total_copies'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ];
    }
}