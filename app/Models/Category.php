<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Category extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /**
     * ទាញឈ្មោះប្រភេទសៀវភៅតាម Column ពិតដែលមានក្នុង MySQL
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->attributes['name']
            ?? $this->attributes['category_name']
            ?? $this->attributes['name_en']
            ?? $this->attributes['name_km']
            ?? $this->attributes['title']
            ?? ('Category #' . $this->id);
    }

    /**
     * ទាញបញ្ជី Categories ទាំងអស់ដោយគ្មាន Error Unknown column
     */
    public static function listForDropdown(): array
    {
        if (!Schema::hasTable('categories')) {
            return [];
        }

        $columns = Schema::getColumnListing('categories');
        $sortCol = collect(['name', 'category_name', 'name_en', 'name_km', 'title', 'id'])
            ->first(fn ($col) => in_array($col, $columns, true)) ?? 'id';

        return static::query()
            ->orderBy($sortCol)
            ->get()
            ->map(fn (self $cat) => [
                'id' => $cat->id,
                'name' => $cat->display_name,
                'name_en' => $cat->attributes['name_en'] ?? $cat->display_name,
                'name_km' => $cat->attributes['name_km'] ?? $cat->display_name,
            ])
            ->all();
    }
}