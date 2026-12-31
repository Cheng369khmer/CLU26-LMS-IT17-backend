<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Writes every successful change made by a signed-in user to the audit log. */
class LogActivity
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }
        // Read the names first: the action may delete the record.
        $subject = $this->subject($request);
        $response = $next($request);

        if ($response->isSuccessful() && $request->user()) {
            DB::table('activity_logs')->insert([
                'user_id' => $request->user()->id,
                'action' => substr($request->method() . ' ' . preg_replace('#^api/#', '', $request->route()->uri()), 0, 50),
                'entity' => mb_substr($subject, 0, 50),
                'entity_id' => is_numeric($request->route('id')) ? (int) $request->route('id') : null,
                'new_values' => json_encode($request->except(['password', 'password_confirmation', 'current_password', 'file', 'cover_image'])),
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        }

        return $response;
    }

    private function subject(Request $request): string
    {
        $uri = $request->route()->uri();
        $id = $request->route('id');
        foreach (['borrow-requests' => 'borrow_requests', 'reservations' => 'reservations'] as $part => $table) {
            if (str_contains($uri, $part) && is_numeric($id)) {
                $row = DB::table($table)->where('id', $id)->first();

                return $row ? $this->name($row->user_id) . ' · ' . $this->title($row->book_id) : "$table #$id";
            }
        }
        if (str_contains($uri, 'students') && is_numeric($id)) {
            return $this->name($id);
        }
        if ($request->input('loan_id')) {
            return 'Loan #' . (int) $request->input('loan_id');
        }

        return trim(($request->input('user_id') ? $this->name($request->input('user_id')) : '')
            . ' ' . ($request->input('book_id') ? $this->title($request->input('book_id')) : ''))
            ?: (string) ($request->input('title') ?? $request->input('name') ?? ($id ? "#$id" : ''));
    }

    private function name(mixed $id): string
    {
        return (string) DB::table('users')->where('id', (int) $id)->value('full_name');
    }

    private function title(mixed $id): string
    {
        return (string) DB::table('books')->where('id', (int) $id)->value('title');
    }
}
