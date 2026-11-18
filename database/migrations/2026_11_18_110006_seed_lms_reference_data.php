<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Reference data the app cannot work without:
 *  - roles (users.role_id defaults to 3 = student, so role 3 must exist before anyone registers)
 *  - the default business rules in `settings` (money values are in KHR)
 * insertOrIgnore: rows that already exist (for example from lms_a2.sql) are left untouched.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('roles')->insertOrIgnore([
            ['id' => 1, 'name' => 'admin'],
            ['id' => 2, 'name' => 'librarian'],
            ['id' => 3, 'name' => 'student'],
        ]);

        DB::table('settings')->insertOrIgnore([
            ['setting_key' => 'loan_days',             'setting_value' => '14',     'value_type' => 'int', 'description' => 'Loan period in days'],
            ['setting_key' => 'max_books_per_student', 'setting_value' => '3',      'value_type' => 'int', 'description' => 'Maximum books a student can borrow at once'],
            ['setting_key' => 'renew_max',             'setting_value' => '2',      'value_type' => 'int', 'description' => 'Maximum number of renewals per loan'],
            ['setting_key' => 'renew_days',            'setting_value' => '7',      'value_type' => 'int', 'description' => 'Days added by each renewal'],
            ['setting_key' => 'fine_per_day',          'setting_value' => '2000',   'value_type' => 'int', 'description' => 'Overdue fine per day (KHR)'],
            ['setting_key' => 'max_unpaid_fine',       'setting_value' => '200000', 'value_type' => 'int', 'description' => 'Borrowing is blocked above this unpaid fine total (KHR), BR-16'],
            ['setting_key' => 'reservation_hold_days', 'setting_value' => '3',      'value_type' => 'int', 'description' => 'Days a reserved book is held for the member'],
            ['setting_key' => 'max_failed_logins',     'setting_value' => '5',      'value_type' => 'int', 'description' => 'Failed logins before the account is locked'],
            ['setting_key' => 'require_2fa_admin',     'setting_value' => '1',      'value_type' => 'int', 'description' => 'Admin accounts must use 2FA (1 = yes), BR-17'],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Nothing to undo: the table migrations drop these tables when they are rolled back.
    }
};
