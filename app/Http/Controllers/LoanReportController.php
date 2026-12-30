<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanReportController extends Controller
{
    /** GET /api/staff/loans-report?type=borrowing|returns */
    public function index(Request $request)
    {
        $p = $request->validate([
            'type' => 'required|in:borrowing,returns',
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'q' => 'nullable|string|max:100',
        ]);
        $returns = $p['type'] === 'returns';
        $dateColumn = $returns ? 'l.return_date' : 'l.loan_date';
        $today = now('Asia/Phnom_Penh')->toDateString();
        $limit = (float) (DB::table('settings')->where('setting_key', 'max_unpaid_fine')->value('setting_value') ?? 0);

        $unpaid = DB::table('fines')->where('status', 'unpaid')
            ->groupBy('user_id')->selectRaw('user_id, SUM(amount) as total')->pluck('total', 'user_id');

        $query = DB::table('loans as l')
            ->join('users as u', 'u.id', '=', 'l.user_id')
            ->leftJoin('students as s', 's.user_id', '=', 'u.id')
            ->join('book_copies as c', 'c.id', '=', 'l.copy_id')
            ->join('books as b', 'b.id', '=', 'c.book_id')
            ->when($returns, fn ($q) => $q->whereNotNull('l.return_date'))
            ->when($p['from'] ?? null, fn ($q, $d) => $q->whereDate($dateColumn, '>=', $d))
            ->when($p['to'] ?? null, fn ($q, $d) => $q->whereDate($dateColumn, '<=', $d))
            ->when($p['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('u.full_name', 'like', "%{$term}%")
                ->orWhere('s.student_card_no', 'like', "%{$term}%")
                ->orWhere('b.title', 'like', "%{$term}%")))
            ->orderByDesc($dateColumn);

        $rows = $query->get([
            'l.id', 'l.user_id', 'u.full_name as borrower', 's.student_card_no as student_id',
            'b.title as book', 'b.isbn', 'l.loan_date', 'l.due_date', 'l.return_date',
        ]);
        $fines = DB::table('fines')->where('status', '!=', 'waived')->whereIn('loan_id', $rows->pluck('id'))
            ->groupBy('loan_id')->selectRaw('loan_id, SUM(amount) as total')->pluck('total', 'loan_id');

        $rows->transform(function ($r) use ($fines, $unpaid, $limit, $today) {
            $end = substr((string) ($r->return_date ?? $today), 0, 10);
            $late = $end > substr((string) $r->due_date, 0, 10);
            $r->status = $r->return_date ? ($late ? 'late' : 'returned') : ($late ? 'overdue' : 'active');
            $r->fine = (float) ($fines[$r->id] ?? 0);
            $r->blocked = $limit > 0 && (float) ($unpaid[$r->user_id] ?? 0) >= $limit;
            return $r;
        });

        return response()->json([
            'summary' => [
                'total' => $rows->count(),
                'active' => $rows->where('status', 'active')->count(),
                'on_time' => $rows->where('status', 'returned')->count(),
                'late' => $rows->whereIn('status', ['late', 'overdue'])->count(),
                'borrowers' => $rows->pluck('user_id')->unique()->count(),
                'fines' => $rows->sum('fine'),
            ],
            'rows' => $rows->values(),
        ]);
    }
}
