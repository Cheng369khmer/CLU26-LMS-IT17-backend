<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReportService
{
    private const TITLES = [
        'r1' => ['en' => 'R1 - Book inventory', 'km' => 'R1 - បញ្ជីសៀវភៅ'],
        'r2' => ['en' => 'R2 - Summary by category', 'km' => 'R2 - សង្ខេបតាមប្រភេទ'],
        'r3' => ['en' => 'R3 - Low / out of stock (available ≤ :n)', 'km' => 'R3 - ជិតអស់ / អស់ស្តុក (នៅសល់ ≤ :n)'],
    ];

    private const LABELS = [
        'en' => [
            'isbn' => 'ISBN', 'title' => 'Title', 'author' => 'Author', 'category' => 'Category',
            'titles' => 'Titles', 'total_copies' => 'Total', 'available_copies' => 'Available',
            'on_loan' => 'On loan', 'status' => 'Status',
            's_titles' => 'Titles', 's_copies' => 'Total copies', 's_available' => 'Available',
            's_categories' => 'Categories', 's_flagged' => 'Books flagged',
            's_out' => 'Out of stock', 's_low' => 'Low stock', 'none' => 'Uncategorized',
        ],
        'km' => [
            'isbn' => 'ISBN', 'title' => 'ចំណងជើង', 'author' => 'អ្នកនិពន្ធ', 'category' => 'ប្រភេទ',
            'titles' => 'ចំណងជើង', 'total_copies' => 'សរុប', 'available_copies' => 'នៅទំនេរ',
            'on_loan' => 'កំពុងខ្ចី', 'status' => 'ស្ថានភាព',
            's_titles' => 'ចំណងជើង', 's_copies' => 'ចំនួនក្បាលសរុប', 's_available' => 'នៅទំនេរ',
            's_categories' => 'ប្រភេទ', 's_flagged' => 'សៀវភៅត្រូវតាមដាន',
            's_out' => 'អស់ស្តុក', 's_low' => 'ជិតអស់', 'none' => 'មិនមានប្រភេទ',
        ],
    ];

    private const NUMERIC = ['titles', 'total_copies', 'available_copies', 'on_loan'];

    public function build(string $code, array $p): array
    {
        $lang = $p['lang'] ?? 'en';
        $n = (int) ($p['threshold'] ?? 1);
        $l = self::LABELS[$lang];

        [$keys, $rows, $summary] = match ($code) {
            'r1' => $this->inventory($p, $l),
            'r2' => $this->byCategory($p, $l),
            'r3' => $this->lowStock($p, $l, $n),
        };

        // Only sort by a column that this report really has.
        if (in_array($p['sort'] ?? null, $keys, true)) {
            $rows = $rows->sortBy($p['sort'], SORT_NATURAL | SORT_FLAG_CASE, ($p['dir'] ?? 'asc') === 'desc');
        }

        return [
            'code' => $code,
            'title' => str_replace(':n', (string) $n, self::TITLES[$code][$lang]),
            'generated_at' => now('Asia/Phnom_Penh')->format('Y/m/d H:i'),
            'summary' => $summary,
            'columns' => array_map(fn ($k) => [
                'key' => $k,
                'label' => $l[$k],
                'num' => in_array($k, self::NUMERIC, true),
            ], $keys),
            'rows' => $rows->values()->all(),
        ];
    }

    /** Category list. Without a language (the dropdown) it shows both names. */
    public function categories(?string $lang = null): Collection
    {
        return DB::table('categories')
            ->when($this->softDeletes('categories'), fn ($q) => $q->whereNull('deleted_at'))
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_kh'])
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => match (true) {
                    blank($c->name_kh) => $c->name_en,
                    $lang === 'km' => $c->name_kh,
                    $lang === 'en' => $c->name_en,
                    default => "{$c->name_kh} ({$c->name_en})",
                },
            ]);
    }

    /** True when the table has a deleted_at column (soft deletes). Checked once per request. */
    private function softDeletes(string $table): bool
    {
        static $cache = [];

        return $cache[$table] ??= Schema::hasColumn($table, 'deleted_at');
    }

    /** One row per book. Copy counts come from the books table. */
    private function books(array $p, array $l, bool $search = true): Collection
    {
        $category = ($p['lang'] ?? 'en') === 'km'
            ? "COALESCE(NULLIF(c.name_kh, ''), NULLIF(c.name_en, ''))"
            : "COALESCE(NULLIF(c.name_en, ''), NULLIF(c.name_kh, ''))";

        $q = DB::table('books as b')
            ->leftJoin('categories as c', function ($j) {
                $j->on('c.id', '=', 'b.category_id');
                if ($this->softDeletes('categories')) {
                    $j->whereNull('c.deleted_at');
                }
            })
            ->orderBy('b.title')
            ->select('b.isbn', 'b.title', 'b.author', 'b.category_id', 'b.total_copies', 'b.available_copies')
            ->selectRaw("$category as category");

        if ($this->softDeletes('books')) {
            $q->whereNull('b.deleted_at');
        }

        if (! empty($p['category_id'])) {
            $q->where('b.category_id', $p['category_id']);
        }

        if ($search && filled($p['q'] ?? null)) {
            $like = '%' . addcslashes(mb_strtolower($p['q']), '%_\\') . '%';
            $q->where(function ($w) use ($like) {
                foreach (['b.title', 'b.isbn', 'b.author'] as $col) {
                    $w->orWhereRaw("LOWER($col) LIKE ?", [$like]);
                }
            });
        }

        return $q->get()->map(fn ($r) => [
            'isbn' => $r->isbn,
            'title' => $r->title,
            'author' => $r->author,
            // A book whose category was deleted counts as uncategorized, so R2 adds up to R1.
            'category_id' => $r->category === null ? null : $r->category_id,
            'category' => $r->category ?? $l['none'],
            'total_copies' => (int) $r->total_copies,
            'available_copies' => (int) $r->available_copies,
            'on_loan' => max(0, (int) $r->total_copies - (int) $r->available_copies),
        ]);
    }

    private function inventory(array $p, array $l): array
    {
        $rows = $this->books($p, $l);

        return [
            ['isbn', 'title', 'author', 'category', 'total_copies', 'available_copies', 'on_loan'],
            $rows,
            [
                ['label' => $l['s_titles'], 'value' => $rows->count()],
                ['label' => $l['s_copies'], 'value' => $rows->sum('total_copies')],
                ['label' => $l['s_available'], 'value' => $rows->sum('available_copies')],
            ],
        ];
    }

    private function byCategory(array $p, array $l): array
    {
        $grouped = $this->books($p, $l, false)->groupBy(fn ($b) => $b['category_id'] ?? 0);

        // Include categories that have no books yet.
        $cats = $this->categories($p['lang'] ?? 'en')->pluck('name', 'id');
        if (! empty($p['category_id'])) {
            $cats = $cats->only([$p['category_id']]);
        } elseif ($grouped->has(0)) {
            $cats->put(0, $l['none']);
        }

        $rows = $cats->map(function ($name, $id) use ($grouped) {
            $books = $grouped->get($id, collect());

            return [
                'category' => $name,
                'titles' => $books->count(),
                'total_copies' => $books->sum('total_copies'),
                'available_copies' => $books->sum('available_copies'),
                'on_loan' => $books->sum('on_loan'),
            ];
        })->values();

        if (filled($p['q'] ?? null)) {
            $rows = $rows->filter(fn ($r) => mb_stripos($r['category'], $p['q']) !== false);
        }

        return [
            ['category', 'titles', 'total_copies', 'available_copies', 'on_loan'],
            $rows,
            [
                ['label' => $l['s_categories'], 'value' => $rows->count()],
                ['label' => $l['s_titles'], 'value' => $rows->sum('titles')],
                ['label' => $l['s_copies'], 'value' => $rows->sum('total_copies')],
            ],
        ];
    }

    private function lowStock(array $p, array $l, int $n): array
    {
        $rows = $this->books($p, $l)
            ->filter(fn ($b) => $b['available_copies'] <= $n)
            ->map(fn ($b) => $b + [
                'status' => $b['available_copies'] === 0 ? $l['s_out'] : $l['s_low'],
                'status_code' => $b['available_copies'] === 0 ? 'out' : 'low',
            ]);

        return [
            ['isbn', 'title', 'category', 'total_copies', 'available_copies', 'status'],
            $rows,
            [
                ['label' => $l['s_flagged'], 'value' => $rows->count()],
                ['label' => $l['s_out'], 'value' => $rows->where('status_code', 'out')->count()],
                ['label' => $l['s_low'], 'value' => $rows->where('status_code', 'low')->count()],
            ],
        ];
    }
}