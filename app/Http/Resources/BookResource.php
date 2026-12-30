<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $coverUrl = null;
        if (!empty($this->cover_image)) {
            $coverUrl = str_starts_with($this->cover_image, 'http')
                ? $this->cover_image
                : asset('storage/' . ltrim($this->cover_image, '/'));
        }

        return [
            'id' => $this->id,
            'isbn' => $this->isbn,
            'title' => $this->title,
            'author' => $this->author,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', function () {
                return [
                    'id' => $this->category->id,
                    'name' => $this->category->display_name
                        ?? $this->category->name
                        ?? $this->category->category_name
                        ?? ('Category #' . $this->category->id),
                ];
            }),
            'publisher' => $this->publisher ?? null,
            'language' => $this->language,
            'pages' => $this->pages,
            'edition' => $this->edition,
            'is_borrowable' => (bool) ($this->is_borrowable ?? true),
            'published_year' => $this->published_year ?? null,
            'description' => $this->description ?? null,
            'shelf_location' => $this->shelf_location ?? null,
            'cover_url' => $coverUrl,
            'total_copies' => (int) $this->total_copies,
            'available_copies' => (int) $this->available_copies,
            'is_available' => (int) $this->available_copies > 0,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}