<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CirculationController extends Controller
{
    /** Students and books that match the search, for the Issue form. */
    public function options(Request $request)
    {
        $p = $request->validate(['student' => 'nullable|string|max:100', 'book' => 'nullable|string|max:100']);
        $like = fn ($term) => '%' . addcslashes((string) $term, '%_\\') . '%';

        $students = blank($p['student'] ?? null) ? [] : $this->students()
            ->where(fn ($w) => $w->where('u.full_name', 'like', $like($p['student']))
                ->orWhere('u.email', 'like', $like($p['student']))
                ->orWhere('s.student_card_no', 'like', $like($p['student'])))
            ->limit(8)->get(['u.id', 'u.full_name as name', 's.student_card_no as card', 'u.email']);

        $books = blank($p['book'] ?? null) ? [] : $this->books()
            ->where('available_copies', '>', 0)
            ->where(fn ($w) => $w->where('title', 'like', $like($p['book']))->orWhere('isbn', 'like', $like($p['book'])))
            ->limit(8)->get(['id', 'title', 'isbn', 'available_copies']);

        return response()->json(['students' => $students, 'books' => $books]);
    }

    /** Loans that are not returned yet. */
    public function loans(Request $request)
    {
        $p = $request->validate(['q' => 'nullable|string|max:100', 'overdue' => 'nullable|boolean']);
        $today = $this->now()->toDateString();

        $rows = DB::table('loans as l')
            ->join('users as u', 'u.id', '=', 'l.user_id')
            ->leftJoin('students as s', 's.user_id', '=', 'u.id')
            ->join('book_copies as c', 'c.id', '=', 'l.copy_id')
            ->join('books as b', 'b.id', '=', 'c.book_id')
            ->whereNull('l.return_date')
            ->when($p['overdue'] ?? false, fn ($q) => $q->whereDate('l.due_date', '<', $today))
            ->when($p['q'] ?? null, function ($q, $term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('u.full_name', 'like', $like)
                    ->orWhere('s.student_card_no', 'like', $like)
                    ->orWhere('b.title', 'like', $like)
                    ->orWhere('c.barcode', 'like', $like));
            })
            ->orderBy('l.due_date')->limit(($p['overdue'] ?? false) ? 500 : 50)
            ->get(['l.id', 'u.full_name as member', 's.student_card_no as card', 'b.title as book',
                'c.barcode', 'l.due_date', 'l.renew_count']);

        $rows->each(fn ($r) => $r->overdue = substr((string) $r->due_date, 0, 10) < $today);

        return response()->json(['data' => $rows]);
    }

    public function issue(Request $request)
    {
        $p = $request->validate(['user_id' => 'required|integer', 'book_id' => 'required|integer', 'lang' => 'nullable|in:en,km']);

        $due = DB::transaction(function () use ($request, $p) {
            // Locking the member and the book stops two desks from passing the same limit.
            $student = $this->students()->where('u.id', $p['user_id'])->lockForUpdate()->first(['u.id']);
            abort_unless($student, 422, $this->msg('This is not an active student account.', 'គណនីនេះមិនមែនជានិស្សិតសកម្មទេ។'));

            $open = DB::table('loans')->where('user_id', $student->id)->whereNull('return_date')->count();
            abort_if($open >= $this->setting('max_books_per_student', 3), 422,
                $this->msg('This student has reached the borrowing limit.', 'និស្សិតនេះខ្ចីដល់ចំនួនកំណត់ហើយ។'));

            $unpaid = (float) DB::table('fines')->where('user_id', $student->id)->where('status', 'unpaid')->sum('amount');
            $limit = $this->setting('max_unpaid_fine', 200000);
            abort_if($limit > 0 && $unpaid >= $limit, 422,
                $this->msg('Unpaid fines are too high.', 'ប្រាក់ពិន័យមិនទាន់បង់លើសកំណត់។'));

            $book = $this->books()->where('id', $p['book_id'])->lockForUpdate()->first();
            abort_unless($book && $book->available_copies > 0, 422,
                $this->msg('No copy of this book is available.', 'សៀវភៅនេះអស់ពីស្តុកហើយ។'));

            abort_if(DB::table('books')->where('id', $book->id)->where('is_borrowable', false)->exists(), 422,
                $this->msg('This book is not available for borrowing.', 'សៀវភៅនេះមិនអនុញ្ញាតឱ្យខ្ចីទេ។'));

            $copyId = $this->availableCopy($book);
            $now = $this->now();
            $due = $now->copy()->addDays($this->setting('loan_days', 14))->toDateString();

            DB::table('loans')->insert($this->withTime([
                'user_id' => $student->id, 'copy_id' => $copyId, 'loan_date' => $now->toDateString(),
                'due_date' => $due, 'status' => 'active', 'renew_count' => 0, 'handled_by' => $request->user()->id,
            ], 'issued_at'));
            DB::table('book_copies')->where('id', $copyId)->update(['status' => 'borrowed']);
            DB::table('books')->where('id', $book->id)->decrement('available_copies');

            return $due;
        });

        return response()->json(['due_date' => $due], 201);
    }

    public function returnBook(Request $request)
    {
        $p = $request->validate(['loan_id' => 'required|integer', 'lang' => 'nullable|in:en,km']);

        $fine = DB::transaction(function () use ($p) {
            $loan = $this->openLoan($p['loan_id']);
            $now = $this->now();
            $copy = DB::table('book_copies')->where('id', $loan->copy_id)->first();

            DB::table('loans')->where('id', $loan->id)->update($this->withTime(
                ['return_date' => $now->toDateString(), 'status' => 'returned'], 'returned_at'));
            DB::table('book_copies')->where('id', $loan->copy_id)->update(['status' => 'available']);
            DB::table('books')->where('id', $copy->book_id)
                ->whereColumn('available_copies', '<', 'total_copies')->increment('available_copies');

            $days = $this->daysLate($loan->due_date);
            $amount = $days * $this->setting('fine_per_day', 2000);
            if ($amount > 0) {
                DB::table('fines')->insert(['user_id' => $loan->user_id, 'loan_id' => $loan->id,
                    'amount' => $amount, 'reason' => "Returned $days day(s) late", 'status' => 'unpaid']);
            }

            return $amount;
        });

        return response()->json(['fine' => $fine]);
    }

    public function renew(Request $request)
    {
        $p = $request->validate(['loan_id' => 'required|integer', 'lang' => 'nullable|in:en,km']);

        $due = DB::transaction(function () use ($p) {
            $loan = $this->openLoan($p['loan_id']);
            abort_if($this->daysLate($loan->due_date) > 0, 422,
                $this->msg('An overdue book cannot be renewed.', 'សៀវភៅហួសកំណត់ មិនអាចបន្តបានទេ។'));
            abort_if($loan->renew_count >= $this->setting('renew_max', 2), 422,
                $this->msg('No renewals left for this loan.', 'បន្តខ្ចីគ្រប់ចំនួនកំណត់ហើយ។'));

            $due = \Carbon\Carbon::parse($loan->due_date)->addDays($this->setting('renew_days', 7))->toDateString();
            DB::table('loans')->where('id', $loan->id)->update($this->withTime(
                ['due_date' => $due, 'renew_count' => $loan->renew_count + 1], 'renewed_at'));

            return $due;
        });

        return response()->json(['due_date' => $due]);
    }

    private function students()
    {
        return DB::table('users as u')
            ->join('roles as r', 'r.id', '=', 'u.role_id')
            ->leftJoin('students as s', 's.user_id', '=', 'u.id')
            ->where('r.name', 'student')->where('u.status', 'active');
    }

    private function books()
    {
        return DB::table('books')
            ->when(Schema::hasColumn('books', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'));
    }

    /** A free copy. Books added without copy records get one, up to total_copies. */
    private function availableCopy(object $book): int
    {
        $id = DB::table('book_copies')->where('book_id', $book->id)->where('status', 'available')->value('id');
        if ($id) {
            return (int) $id;
        }

        $count = DB::table('book_copies')->where('book_id', $book->id)->count();
        abort_if($count >= $book->total_copies, 422,
            $this->msg('All copy records of this book are in use.', 'កំណត់ត្រាក្បាលសៀវភៅនេះប្រើអស់ហើយ។'));

        return (int) DB::table('book_copies')->insertGetId([
            'book_id' => $book->id, 'barcode' => "B{$book->id}-" . ($count + 1), 'status' => 'available',
        ]);
    }

    private function openLoan(int $id): object
    {
        $loan = DB::table('loans')->where('id', $id)->whereNull('return_date')->lockForUpdate()->first();
        abort_unless($loan, 422, $this->msg('This loan is already closed.', 'ការខ្ចីនេះបានបិទរួចហើយ។'));

        return $loan;
    }

    private function daysLate(string $due): int
    {
        $today = strtotime($this->now()->toDateString());

        return max(0, (int) round(($today - strtotime(substr($due, 0, 10))) / 86400));
    }

    private function withTime(array $row, string $column): array
    {
        if (Schema::hasColumn('loans', $column)) {
            $row[$column] = $this->now()->format('Y-m-d H:i:s');
        }

        return $row;
    }

    private function setting(string $key, int $default): int
    {
        return (int) (DB::table('settings')->where('setting_key', $key)->value('setting_value') ?? $default);
    }

    private function now()
    {
        return now('Asia/Phnom_Penh');
    }

    private function msg(string $en, string $km): string
    {
        return request('lang') === 'km' ? $km : $en;
    }
}
