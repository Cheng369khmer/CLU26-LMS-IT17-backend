<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Student asks to borrow -> librarian approves (creates the loan) or rejects. */
class BorrowRequestController extends Controller
{
    public function mine(Request $r)
    {
        return response()->json(['data' => $this->rows()->where('x.user_id', $r->user()->id)->get()]);
    }

    public function store(Request $r)
    {
        $p = $r->validate(['book_id' => 'required|integer']);
        $userId = $r->user()->id;

        $id = DB::transaction(function () use ($p, $userId) {
            // Lock the member so a double click cannot create two requests.
            DB::table('users')->where('id', $userId)->lockForUpdate()->first();
            $book = DB::table('books')->where('id', $p['book_id'])
                ->when(Schema::hasColumn('books', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))->first();
            abort_unless($book && $book->is_borrowable && $book->available_copies > 0, 422, 'This book cannot be borrowed now.');

            $pending = DB::table('borrow_requests')->where('user_id', $userId)->where('status', 'pending');
            abort_if((clone $pending)->where('book_id', $book->id)->exists(), 422, 'You already requested this book.');
            $open = DB::table('loans')->where('user_id', $userId)->whereNull('return_date')->count();
            abort_if($open + $pending->count() >= $this->setting('max_books_per_student', 3), 422, 'You have reached the borrowing limit.');

            \App\Services\BorrowStanding::check($userId);

            return DB::table('borrow_requests')->insertGetId(['user_id' => $userId, 'book_id' => $book->id, 'status' => 'pending']);
        });

        return response()->json(['id' => $id], 201);
    }

    public function cancel(Request $r, int $id)
    {
        $n = DB::table('borrow_requests')->where('id', $id)->where('user_id', $r->user()->id)
            ->where('status', 'pending')->update(['status' => 'cancelled']);
        abort_unless($n, 422, 'This request cannot be cancelled.');

        return response()->json(['success' => true]);
    }

    public function pending()
    {
        return response()->json(['data' => $this->rows()->where('x.status', 'pending')->reorder('x.id')->get()]);
    }

    public function approve(Request $r, int $id, CirculationController $circulation)
    {
        return DB::transaction(function () use ($r, $id, $circulation) {
            $row = $this->lockPending($id);
            $r->merge(['user_id' => $row->user_id, 'book_id' => $row->book_id]);
            $response = $circulation->issue($r); // same limits and stock rules as the desk
            $this->review($r, $id, 'approved');

            return $response;
        });
    }

    public function reject(Request $r, int $id)
    {
        $p = $r->validate(['reason' => 'required|string|max:255']);
        DB::transaction(function () use ($r, $id, $p) {
            $this->lockPending($id);
            $this->review($r, $id, 'rejected', $p['reason']);
        });

        return response()->json(['success' => true]);
    }

    /** Reservations students made from the book page, waiting for the desk. */
    public function reservations()
    {
        return response()->json(['data' => DB::table('reservations as x')
            ->join('books as b', 'b.id', '=', 'x.book_id')
            ->join('users as u', 'u.id', '=', 'x.user_id')
            ->whereIn('x.status', ['waiting', 'ready'])->orderBy('x.id')
            ->get(['x.id', 'x.status', 'b.title', 'u.full_name as member'])]);
    }

    public function approveReservation(Request $r, int $id, CirculationController $circulation)
    {
        return DB::transaction(function () use ($r, $id, $circulation) {
            $row = $this->lockReservation($id);
            $r->merge(['user_id' => $row->user_id, 'book_id' => $row->book_id]);
            $response = $circulation->issue($r);
            if ($response->isSuccessful()) {
                DB::table('reservations')->where('id', $id)->update(['status' => 'fulfilled']);
            }

            return $response;
        });
    }

    public function rejectReservation(Request $r, int $id)
    {
        $p = $r->validate(['reason' => 'required|string|max:255']);
        DB::transaction(function () use ($id, $p) {
            $this->lockReservation($id);
            DB::table('reservations')->where('id', $id)->update(['status' => 'cancelled', 'reject_reason' => $p['reason']]);
        });

        return response()->json(['success' => true]);
    }

    private function lockReservation(int $id): object
    {
        $row = DB::table('reservations')->where('id', $id)->lockForUpdate()->first();
        abort_unless($row && in_array($row->status, ['waiting', 'ready'], true), 422, 'This reservation was already handled.');

        return $row;
    }

    /** Every student with what they owe and whether borrowing is suspended. */
    public function standing()
    {
        $students = DB::table('users as u')->join('roles as r', 'r.id', '=', 'u.role_id')->where('r.name', 'student')
            ->orderBy('u.full_name')->get(['u.id', 'u.full_name', 'u.borrow_block_reason']);

        return response()->json(['limit' => \App\Services\BorrowStanding::limit(), 'data' => $students->map(fn ($s) => [
            'id' => $s->id, 'name' => $s->full_name, 'reason' => $s->borrow_block_reason,
            'owed' => \App\Services\BorrowStanding::owed((int) $s->id),
        ])]);
    }

    public function block(Request $r, int $id)
    {
        $p = $r->validate(['reason' => 'required|string|max:255']);
        abort_unless($this->student($id)->update(['borrow_block_reason' => $p['reason']]), 422, 'Student not found.');

        return response()->json(['success' => true]);
    }

    public function unblock(int $id)
    {
        $limit = \App\Services\BorrowStanding::limit();
        abort_if($limit > 0 && \App\Services\BorrowStanding::owed($id) >= $limit, 422,
            'The student must pay the fines first. / និស្សិតត្រូវបង់ពិន័យជាមុន។');
        $this->student($id)->update(['borrow_block_reason' => null]);

        return response()->json(['success' => true]);
    }

    private function student(int $id)
    {
        return DB::table('users')->where('id', $id)->where('role_id', DB::table('roles')->where('name', 'student')->value('id'));
    }

    /** A student says they are bringing a book back. The loan closes only when staff receive it. */
    public function requestReturn(Request $r, int $id)
    {
        $n = DB::table('loans')->where('id', $id)->where('user_id', $r->user()->id)->whereNull('return_date')
            ->whereNull('return_requested_at')->update(['return_requested_at' => now('Asia/Phnom_Penh')]);
        abort_unless($n, 422, 'This return was already requested or the loan is closed.');

        return response()->json(['success' => true]);
    }

    public function myReturnRequests(Request $r)
    {
        return response()->json(['data' => DB::table('loans')->where('user_id', $r->user()->id)
            ->whereNull('return_date')->whereNotNull('return_requested_at')->pluck('id')]);
    }

    public function returnRequests()
    {
        return response()->json(['data' => DB::table('loans as l')
            ->join('users as u', 'u.id', '=', 'l.user_id')
            ->join('book_copies as c', 'c.id', '=', 'l.copy_id')
            ->join('books as b', 'b.id', '=', 'c.book_id')
            ->whereNull('l.return_date')->whereNotNull('l.return_requested_at')->orderBy('l.return_requested_at')
            ->get(['l.id', 'b.title', 'u.full_name as member', 'l.due_date'])]);
    }

    private function rows()
    {
        return DB::table('borrow_requests as x')
            ->join('books as b', 'b.id', '=', 'x.book_id')
            ->join('users as u', 'u.id', '=', 'x.user_id')
            ->orderByDesc('x.id')
            ->select('x.id', 'x.status', 'x.reject_reason', 'x.created_at', 'b.title', 'u.full_name as member');
    }

    private function lockPending(int $id): object
    {
        $row = DB::table('borrow_requests')->where('id', $id)->lockForUpdate()->first();
        abort_unless($row && $row->status === 'pending', 422, 'This request was already handled.');

        return $row;
    }

    private function review(Request $r, int $id, string $status, ?string $reason = null): void
    {
        DB::table('borrow_requests')->where('id', $id)->update([
            'status' => $status, 'reject_reason' => $reason,
            'reviewed_by' => $r->user()->id, 'reviewed_at' => now(),
        ]);
    }

    private function setting(string $key, int $default): int
    {
        return (int) (DB::table('settings')->where('setting_key', $key)->value('setting_value') ?? $default);
    }
}
