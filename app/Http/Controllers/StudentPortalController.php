<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentPortalController extends Controller
{
    public function myLoans(Request $request): JsonResponse
    {
        $loans = DB::table('loans as l')
            ->join('book_copies as c', 'c.id', '=', 'l.copy_id')
            ->join('books as b', 'b.id', '=', 'c.book_id')
            ->where('l.user_id', $request->user()->id)
            ->orderByDesc('l.loan_date')
            ->get([
                'l.id', 'b.id as book_id', 'b.title', 'b.isbn',
                'l.loan_date', 'l.due_date', 'l.return_date', 'l.status', 'l.renew_count',
            ]);

        return response()->json(['success' => true, 'data' => $loans]);
    }

    public function reserveBook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
        ]);

        $user = $request->user();
        $bookId = (int) $validated['book_id'];

        $reservation = DB::transaction(function () use ($user, $bookId) {
            $book = Book::lockForUpdate()->findOrFail($bookId);

            // ពិនិត្យកុំឱ្យកក់ជាន់គ្នាបើមាន reservation កំពុងរង់ចាំ
            if (Schema::hasTable('reservations')) {
                $exists = DB::table('reservations')
                    ->where('user_id', $user->id)
                    ->where('book_id', $book->id)
                    ->whereIn('status', ['waiting', 'ready'])
                    ->exists();

                if ($exists) {
                    return ['duplicate' => true];
                }

                $id = DB::table('reservations')->insertGetId([
                    'user_id' => $user->id,
                    'book_id' => $book->id,
                    'status' => 'waiting',
                    'created_at' => now(),
                ]);

                return [
                    'duplicate' => false,
                    'reservation' => [
                        'id' => $id,
                        'user_id' => $user->id,
                        'book_id' => $book->id,
                        'status' => 'waiting',
                    ],
                ];
            }

            return ['missing_table' => true];
        });

        if (! empty($reservation['missing_table'])) {
            return response()->json([
                'success' => false,
                'message' => 'Reservations table is not available.',
            ], 500);
        }

        if (! empty($reservation['duplicate'])) {
            return response()->json([
                'success' => false,
                'message' => 'You already have an active reservation for this book.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Book reserved successfully.',
            'data' => $reservation['reservation'],
        ], 201);
    }
}