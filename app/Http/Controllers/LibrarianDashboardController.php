<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LibrarianDashboardController extends Controller
{
    /** GET /api/staff/librarian-dashboard */
    public function index()
    {
        $now = now('Asia/Phnom_Penh');
        $today = $now->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();
        $weekStart = $now->copy()->subDays(6)->toDateString();

        $books = fn () => DB::table('books')
            ->when(Schema::hasColumn('books', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'));
        $borrowed = fn (string $d) => DB::table('loans')->whereDate('loan_date', $d)->count();
        $returned = fn (string $d) => DB::table('loans')->whereDate('return_date', $d)->count();
        $overdue = fn () => DB::table('loans')->whereNull('return_date')->whereDate('due_date', '<', $today);

        // Current week, Sunday to Saturday. Days still to come have no value.
        $sunday = $now->copy()->startOfWeek(0);
        $week = collect(range(0, 6))->map(function ($i) use ($sunday, $today, $borrowed, $returned) {
            $d = $sunday->copy()->addDays($i)->toDateString();
            $future = $d > $today;

            return ['date' => $d, 'borrowed' => $future ? null : $borrowed($d), 'returned' => $future ? null : $returned($d)];
        });

        // Time columns come from the migration; the page still works before it runs.
        $times = array_values(array_filter(['issued_at', 'renewed_at', 'returned_at'],
            fn ($c) => Schema::hasColumn('loans', $c)));
        $hasTimes = count($times) === 3;

        $details = fn ($q) => $q
            ->join('users as u', 'u.id', '=', 'l.user_id')
            ->leftJoin('students as s', 's.user_id', '=', 'u.id')
            ->join('book_copies as c', 'c.id', '=', 'l.copy_id')
            ->join('books as b', 'b.id', '=', 'c.book_id')
            ->select('l.id', 'u.full_name as member', 's.student_card_no as card', 'b.title as book',
                'l.loan_date', 'l.due_date', 'l.return_date');

        $order = $hasTimes
            ? 'COALESCE(l.returned_at, l.return_date, l.renewed_at, l.issued_at, l.loan_date) DESC'
            : 'COALESCE(l.return_date, l.loan_date) DESC';

        $recent = $details(DB::table('loans as l'))
            ->when($hasTimes, fn ($q) => $q->addSelect('l.issued_at', 'l.renewed_at', 'l.returned_at'))
            ->orderByRaw($order)
            ->orderByDesc('l.id')->limit(5)->get()
            ->map(function ($r) {
                $type = $r->return_date ? 'returned' : (($r->renewed_at ?? null) ? 'renewed' : 'issued');
                $at = match ($type) {
                    'returned' => $r->returned_at ?? null,
                    'renewed' => $r->renewed_at,
                    default => $r->issued_at ?? null,
                };

                return [
                    'id' => $r->id, 'member' => $r->member, 'card' => $r->card, 'book' => $r->book,
                    'type' => $type,
                    'date' => substr((string) ($at ?? $r->return_date ?? $r->loan_date), 0, 10),
                    'time' => $at ? substr((string) $at, 11, 5) : null,
                ];
            });

        $alerts = $details(DB::table('loans as l'))
            ->whereNull('l.return_date')->whereDate('l.due_date', '<', $today)
            ->orderBy('l.due_date')->limit(4)->get()
            ->map(fn ($r) => [
                'id' => $r->id, 'member' => $r->member, 'card' => $r->card, 'book' => $r->book,
                'days' => (int) round((strtotime($today) - strtotime(substr((string) $r->due_date, 0, 10))) / 86400),
            ]);

        return response()->json([
            'stats' => [
                'total_books' => $books()->count(),
                'new_books' => $books()->whereDate('created_at', '>=', $now->copy()->startOfMonth()->toDateString())->count(),
                'borrowed_today' => $borrowed($today),
                'borrowed_yesterday' => $borrowed($yesterday),
                'returned_today' => $returned($today),
                'returned_yesterday' => $returned($yesterday),
                'overdue' => $overdue()->count(),
                'overdue_14' => $overdue()->whereDate('due_date', '<', $now->copy()->subDays(14)->toDateString())->count(),
                'new_members' => DB::table('users as u')->join('roles as r', 'r.id', '=', 'u.role_id')
                    ->where('r.name', 'student')->whereDate('u.created_at', '>=', $weekStart)->count(),
            ],
            'today' => $today,
            'week' => $week,
            'recent' => $recent,
            'alerts' => $alerts,
        ]);
    }
}
