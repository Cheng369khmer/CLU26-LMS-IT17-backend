<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class BookCatalogService
{
    /**
     * បង្កើតសៀវភៅថ្មី + Upload រូបគម្រប + កត់ត្រា Audit Log
     */
    public function createBook(array $data, ?UploadedFile $coverFile, int $actorUserId): Book
    {
        return DB::transaction(function () use ($data, $coverFile, $actorUserId) {
            if ($coverFile) {
                $data['cover_image'] = $coverFile->store('books/covers', 'public');
            }

            if (!isset($data['available_copies'])) {
                $data['available_copies'] = $data['total_copies'];
            }

            $cleanData = $this->onlyBookColumns($data);

            $book = Book::create($cleanData);

            $this->writeAuditLog(
                $actorUserId,
                "CREATE_BOOK: Created book #{$book->id} ({$book->isbn} - {$book->title})"
            );

            return Schema::hasTable('categories') ? $book->load('category') : $book;
        });
    }

    /**
     * កែប្រែព័ត៌មានសៀវភៅ + ប្តូររូបគម្រប (បើមាន) + កត់ត្រា Audit Log
     */
    public function updateBook(Book $book, array $data, ?UploadedFile $coverFile, int $actorUserId): Book
    {
        return DB::transaction(function () use ($book, $data, $coverFile, $actorUserId) {
            if ($coverFile) {
                if ($book->cover_image && !str_starts_with($book->cover_image, 'http')) {
                    Storage::disk('public')->delete($book->cover_image);
                }
                $data['cover_image'] = $coverFile->store('books/covers', 'public');
            } else {
                unset($data['cover_image']);
            }

            $cleanData = $this->onlyBookColumns($data);

            $book->update($cleanData);

            $this->writeAuditLog(
                $actorUserId,
                "UPDATE_BOOK: Updated book #{$book->id} ({$book->isbn} - {$book->title})"
            );

            return Schema::hasTable('categories') ? $book->fresh('category') : $book->fresh();
        });
    }

    /**
     * លុបសៀវភៅ (ការពារមិនឱ្យលុបប្រសិនបើកំពុងមាននិស្សិតខ្ចី ឬកក់) + កត់ត្រា Audit Log
     */
    public function deleteBook(Book $book, int $actorUserId): void
    {
        DB::transaction(function () use ($book, $actorUserId) {
            $hasActiveLoans = false;

            if (Schema::hasTable('borrow_records')) {
                $hasActiveLoans = DB::table('borrow_records')
                    ->where('book_id', $book->id)
                    ->whereIn('status', ['borrowed', 'reserved', 'overdue'])
                    ->exists();
            } elseif (Schema::hasTable('loans')) {
                $hasActiveLoans = DB::table('loans as l')
                    ->join('book_copies as c', 'c.id', '=', 'l.copy_id')
                    ->where('c.book_id', $book->id)
                    ->whereNull('l.return_date')
                    ->exists();
            }

            if ($hasActiveLoans) {
                throw new RuntimeException('Cannot delete this book because it has active borrowed or reserved records.');
            }

            $bookSummary = "#{$book->id} ({$book->isbn} - {$book->title})";
            $oldCover = $book->cover_image;

            $book->delete();

            if ($oldCover && !str_starts_with($oldCover, 'http')) {
                Storage::disk('public')->delete($oldCover);
            }

            $this->writeAuditLog(
                $actorUserId,
                "DELETE_BOOK: Deleted book {$bookSummary}"
            );
        });
    }

    /**
     * បង្កើតប្រភេទសៀវភៅថ្មី (Category) ចូល MySQL + កត់ត្រា Audit Log
     */
    public function createCategory(array $data, int $actorUserId): array
    {
        if (!Schema::hasTable('categories')) {
            throw new RuntimeException('Categories table does not exist in database.');
        }

        $nameEn = trim($data['name']);
        $nameKm = trim((string) ($data['name_km'] ?? ''));

        // ពិនិត្យកុំឱ្យមានឈ្មោះប្រភេទសៀវភៅស្ទួនគ្នា
        $existing = Category::listForDropdown();
        foreach ($existing as $cat) {
            if (mb_strtolower($cat['name']) === mb_strtolower($nameEn)) {
                throw new RuntimeException('This category already exists.');
            }
        }

        return DB::transaction(function () use ($nameEn, $nameKm, $data, $actorUserId) {
            $cols = Schema::getColumnListing('categories');
            $row = [];

            if (in_array('name', $cols, true)) {
                $row['name'] = $nameEn;
            }
            if (in_array('category_name', $cols, true)) {
                $row['category_name'] = $nameEn;
            }
            if (in_array('name_en', $cols, true)) {
                $row['name_en'] = $nameEn;
            }
            if (in_array('name_km', $cols, true)) {
                $row['name_km'] = $nameKm !== '' ? $nameKm : $nameEn;
            }
            if (in_array('name_kh', $cols, true)) {
                $row['name_kh'] = $nameKm !== '' ? $nameKm : null;
            }
            if (in_array('title', $cols, true)) {
                $row['title'] = $nameEn;
            }
            if (in_array('slug', $cols, true)) {
                $row['slug'] = Str::slug($nameEn) . '-' . Str::lower(Str::random(4));
            }
            if (in_array('description', $cols, true) && !empty($data['description'])) {
                $row['description'] = trim($data['description']);
            }
            if (in_array('created_at', $cols, true)) {
                $row['created_at'] = now();
            }
            if (in_array('updated_at', $cols, true)) {
                $row['updated_at'] = now();
            }

            $id = DB::table('categories')->insertGetId($row);

            $this->writeAuditLog(
                $actorUserId,
                "CREATE_CATEGORY: Created category #{$id} ({$nameEn})"
            );

            return [
                'id' => (int) $id,
                'name' => $nameEn,
                'name_en' => $nameEn,
                'name_km' => $nameKm !== '' ? $nameKm : $nameEn,
            ];
        });
    }

    /**
     * ច្រោះយកតែ Column ដែលមានពិតប្រាកដក្នុងតារាង books នៃ MySQL។
     * ប្រសិនបើមានតម្លៃណាមួយត្រូវបោះចោល (ព្រោះតារាងខ្វះ Column) នឹងកត់ត្រា Warning ក្នុង
     * storage/logs/laravel.log ដើម្បីកុំឱ្យទិន្នន័យបាត់ស្ងាត់ៗ (ឧ. author, available_copies)។
     */
    private function onlyBookColumns(array $data): array
    {
        $validColumns = array_flip(Schema::getColumnListing('books'));
        $dropped = array_keys(array_diff_key($data, $validColumns));

        if ($dropped !== []) {
            Log::warning('books table is missing columns; these values were NOT saved.', [
                'columns' => $dropped,
            ]);
        }

        return array_intersect_key($data, $validColumns);
    }

    /**
     * កត់ត្រាសកម្មភាពចូលតារាង audit_logs
     */
    private function writeAuditLog(int $userId, string $action): void
    {
        if (!Schema::hasTable('activity_logs')) {
            return;
        }

        $payload = [
            'user_id' => $userId,
            'action' => $action,
        ];

        if (Schema::hasColumn('activity_logs', 'created_at')) {
            $payload['created_at'] = now();
        }
        if (Schema::hasColumn('activity_logs', 'updated_at')) {
            $payload['updated_at'] = now();
        }

        DB::table('activity_logs')->insert(array_intersect_key($payload, array_flip(Schema::getColumnListing('activity_logs'))));
    }
}