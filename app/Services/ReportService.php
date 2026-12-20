<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * របាយការណ៍ R1-R3 (ប្រើតារាង books + categories ប៉ុណ្ណោះ)
 *  R1 = បញ្ជីសៀវភៅទាំងអស់ (Inventory)
 *  R2 = សង្ខេបតាមប្រភេទ (By category)
 *  R3 = សៀវភៅជិតអស់ ឬអស់ស្តុក (Low / out of stock)
 *
 * JSON (ទំព័រ Reports) និង CSV (Export) ប្រើទិន្នន័យដូចគ្នាពី run() តែមួយ។
 */
class ReportService
{
    public const CODES = ['r1', 'r2', 'r3'];

    public const DEFAULT_THRESHOLD = 1;

    /**
     * @param  array{lang?: string, threshold?: int|string|null}  $filters
     * @return array{code: string, title: string, columns: array<int, array{key: string, label: string}>, rows: array<int, array<string, mixed>>, summary: array<int, array{label: string, value: int|string}>, generated_at: string}
     */
    public function run(string $code, array $filters = []): array
    {
        $code = strtolower($code);
        $km = ($filters['lang'] ?? 'en') === 'km';

        $report = match ($code) {
            'r1' => $this->r1($km),
            'r2' => $this->r2($km),
            'r3' => $this->r3($km, $this->threshold($filters['threshold'] ?? null)),
            default => throw new InvalidArgumentException("Unknown report: {$code}"),
        };

        return ['code' => $code] + $report + ['generated_at' => now()->format('Y-m-d H:i')];
    }

    /* ---------------- R1: Book inventory ---------------- */
    private function r1(bool $km): array
    {
        $rows = $this->baseQuery()
            ->orderBy('b.title')
            ->get()
            ->map(fn ($b) => [
                'isbn' => $b->isbn ?? '',
                'title' => $b->title,
                'author' => $b->author ?? '',
                'category' => $this->categoryName($b, $km),
                'total_copies' => (int) $b->total_copies,
                'available_copies' => (int) $b->available_copies,
                'on_loan' => max((int) $b->total_copies - (int) $b->available_copies, 0),
            ])
            ->values()
            ->all();

        return [
            'title' => $km ? 'R1 - បញ្ជីសៀវភៅទាំងអស់' : 'R1 - Book inventory',
            'columns' => [
                $this->col('isbn', 'ISBN', 'ISBN', $km),
                $this->col('title', 'Title', 'ចំណងជើង', $km),
                $this->col('author', 'Author', 'អ្នកនិពន្ធ', $km),
                $this->col('category', 'Category', 'ប្រភេទ', $km),
                $this->col('total_copies', 'Total', 'សរុប', $km),
                $this->col('available_copies', 'Available', 'នៅសល់', $km),
                $this->col('on_loan', 'On loan', 'កំពុងខ្ចី', $km),
            ],
            'rows' => $rows,
            'summary' => $this->totals($rows, $km),
        ];
    }

    /* ---------------- R2: By category ---------------- */
    private function r2(bool $km): array
    {
        $groups = [];
        foreach ($this->baseQuery()->get() as $b) {
            $name = $this->categoryName($b, $km);
            $g = &$groups[$name];
            $g ??= ['category' => $name, 'titles' => 0, 'total_copies' => 0, 'available_copies' => 0, 'on_loan' => 0];
            $g['titles']++;
            $g['total_copies'] += (int) $b->total_copies;
            $g['available_copies'] += (int) $b->available_copies;
            $g['on_loan'] += max((int) $b->total_copies - (int) $b->available_copies, 0);
            unset($g);
        }

        ksort($groups);
        $rows = array_values($groups);

        return [
            'title' => $km ? 'R2 - សង្ខេបតាមប្រភេទ' : 'R2 - Summary by category',
            'columns' => [
                $this->col('category', 'Category', 'ប្រភេទ', $km),
                $this->col('titles', 'Titles', 'ចំណងជើង', $km),
                $this->col('total_copies', 'Total', 'សរុប', $km),
                $this->col('available_copies', 'Available', 'នៅសល់', $km),
                $this->col('on_loan', 'On loan', 'កំពុងខ្ចី', $km),
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => $km ? 'ប្រភេទ' : 'Categories', 'value' => count($rows)],
                ['label' => $km ? 'ចំណងជើង' : 'Titles', 'value' => array_sum(array_column($rows, 'titles'))],
                ['label' => $km ? 'ចំនួនសរុប' : 'Total copies', 'value' => array_sum(array_column($rows, 'total_copies'))],
            ],
        ];
    }

    /* ---------------- R3: Low / out of stock ---------------- */
    private function r3(bool $km, int $threshold): array
    {
        $rows = $this->baseQuery()
            ->where('b.available_copies', '<=', $threshold)
            ->orderBy('b.available_copies')
            ->orderBy('b.title')
            ->get()
            ->map(fn ($b) => [
                'isbn' => $b->isbn ?? '',
                'title' => $b->title,
                'category' => $this->categoryName($b, $km),
                'total_copies' => (int) $b->total_copies,
                'available_copies' => (int) $b->available_copies,
                'stock_status' => (int) $b->available_copies <= 0
                    ? ($km ? 'អស់ស្តុក' : 'Out of stock')
                    : ($km ? 'ជិតអស់' : 'Low stock'),
            ])
            ->values()
            ->all();

        $out = count(array_filter($rows, fn ($r) => $r['available_copies'] <= 0));

        return [
            'title' => ($km ? 'R3 - សៀវភៅជិតអស់ ឬអស់ស្តុក' : 'R3 - Low / out of stock')
                . ' (' . ($km ? 'នៅសល់ ≤ ' : 'available ≤ ') . $threshold . ')',
            'columns' => [
                $this->col('isbn', 'ISBN', 'ISBN', $km),
                $this->col('title', 'Title', 'ចំណងជើង', $km),
                $this->col('category', 'Category', 'ប្រភេទ', $km),
                $this->col('total_copies', 'Total', 'សរុប', $km),
                $this->col('available_copies', 'Available', 'នៅសល់', $km),
                $this->col('stock_status', 'Status', 'ស្ថានភាព', $km),
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => $km ? 'សៀវភៅដែលត្រូវតាមដាន' : 'Books flagged', 'value' => count($rows)],
                ['label' => $km ? 'អស់ស្តុក' : 'Out of stock', 'value' => $out],
                ['label' => $km ? 'ជិតអស់' : 'Low stock', 'value' => count($rows) - $out],
            ],
        ];
    }

    /* ---------------- Helpers ---------------- */
    private function baseQuery()
    {
        $q = DB::table('books as b')
            ->leftJoin('categories as c', 'c.id', '=', 'b.category_id')
            ->select('b.id', 'b.isbn', 'b.title', 'b.total_copies', 'b.available_copies',
                'c.name_en as category_en', 'c.name_kh as category_kh');

        // Column ទាំងនេះបន្ថែមដោយ migration ក្រោយ ដូច្នេះពិនិត្យមុនប្រើ
        if (Schema::hasColumn('books', 'author')) {
            $q->addSelect('b.author');
        }

        return $q;
    }

    private function categoryName(object $row, bool $km): string
    {
        $kh = trim((string) ($row->category_kh ?? ''));
        $en = trim((string) ($row->category_en ?? ''));

        if ($km && $kh !== '') {
            return $kh;
        }

        return $en !== '' ? $en : ($kh !== '' ? $kh : ($km ? 'គ្មានប្រភេទ' : 'Uncategorized'));
    }

    private function col(string $key, string $en, string $kh, bool $km): array
    {
        return ['key' => $key, 'label' => $km ? $kh : $en];
    }

    private function totals(array $rows, bool $km): array
    {
        return [
            ['label' => $km ? 'ចំណងជើង' : 'Titles', 'value' => count($rows)],
            ['label' => $km ? 'ចំនួនសរុប' : 'Total copies', 'value' => array_sum(array_column($rows, 'total_copies'))],
            ['label' => $km ? 'នៅសល់' : 'Available', 'value' => array_sum(array_column($rows, 'available_copies'))],
        ];
    }

    private function threshold(mixed $value): int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return self::DEFAULT_THRESHOLD;
        }

        return max(0, min((int) $value, 1000));
    }
}
