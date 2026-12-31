<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Decides whether a student may start a new loan. */
class BorrowStanding
{
    /** Unpaid fines plus the fines already building up on overdue books. */
    public static function owed(int $userId): float
    {
        $today = strtotime(now('Asia/Phnom_Penh')->toDateString());
        $rate = self::setting('fine_per_day', 1000);
        $owed = (float) DB::table('fines')->where('user_id', $userId)->where('status', 'unpaid')->sum('amount');
        foreach (DB::table('loans')->where('user_id', $userId)->whereNull('return_date')->pluck('due_date') as $due) {
            $owed += max(0, (int) round(($today - strtotime(substr($due, 0, 10))) / 86400)) * $rate;
        }

        return $owed;
    }

    public static function limit(): int
    {
        return self::setting('max_unpaid_fine', 20000);
    }

    public static function check(int $userId): void
    {
        abort_if(DB::table('users')->where('id', $userId)->whereNotNull('borrow_block_reason')->exists(), 422,
            'Borrowing is suspended for this account. / គណនីនេះត្រូវបានផ្អាកការខ្ចី។');
        abort_if(self::limit() > 0 && self::owed($userId) >= self::limit(), 422,
            'Fines reached the limit. Please pay first. / ពិន័យដល់កំណត់ សូមបង់ជាមុន។');
    }

    private static function setting(string $key, int $default): int
    {
        return (int) (DB::table('settings')->where('setting_key', $key)->value('setting_value') ?? $default);
    }
}
