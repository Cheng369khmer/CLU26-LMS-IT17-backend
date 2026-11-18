<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The 33 foreign keys of the LMS schema (from lms_a2.dbml), with the same constraint names as lms_a2.sql.
 * A foreign key that already exists is skipped, so this is safe on a database built with lms_a2.sql.
 */
return new class extends Migration
{
    /**
     * [table, column, referenced table, referenced column, constraint name, on delete, on update]
     */
    private array $foreignKeys = [
        ['users', 'role_id', 'roles', 'id', 'fk_users_role_id_roles', 'no action', 'no action'],
        ['students', 'user_id', 'users', 'id', 'fk_students_user_id_users', 'cascade', 'no action'],
        ['password_resets', 'user_id', 'users', 'id', 'fk_password_resets_user_id_users', 'cascade', 'no action'],
        ['activity_logs', 'user_id', 'users', 'id', 'fk_activity_logs_user_id_users', 'set null', 'no action'],
        ['books', 'category_id', 'categories', 'id', 'fk_books_category_id_categories', 'set null', 'no action'],
        ['books', 'publisher_id', 'publishers', 'id', 'fk_books_publisher_id_publishers', 'set null', 'no action'],
        ['book_authors', 'book_id', 'books', 'id', 'fk_book_authors_book_id_books', 'cascade', 'no action'],
        ['book_authors', 'author_id', 'authors', 'id', 'fk_book_authors_author_id_authors', 'cascade', 'no action'],
        ['book_copies', 'book_id', 'books', 'id', 'fk_book_copies_book_id_books', 'cascade', 'no action'],
        ['digital_books', 'book_id', 'books', 'id', 'fk_digital_books_book_id_books', 'set null', 'no action'],
        ['loans', 'user_id', 'users', 'id', 'fk_loans_user_id_users', 'no action', 'no action'],
        ['loans', 'copy_id', 'book_copies', 'id', 'fk_loans_copy_id_book_copies', 'no action', 'no action'],
        ['loans', 'handled_by', 'users', 'id', 'fk_loans_handled_by_users', 'no action', 'no action'],
        ['reservations', 'user_id', 'users', 'id', 'fk_reservations_user_id_users', 'cascade', 'no action'],
        ['reservations', 'book_id', 'books', 'id', 'fk_reservations_book_id_books', 'cascade', 'no action'],
        ['fines', 'user_id', 'users', 'id', 'fk_fines_user_id_users', 'no action', 'no action'],
        ['fines', 'loan_id', 'loans', 'id', 'fk_fines_loan_id_loans', 'set null', 'no action'],
        ['role_permissions', 'role_id', 'roles', 'id', 'fk_role_permissions_role_id_roles', 'cascade', 'no action'],
        ['role_permissions', 'permission_id', 'permissions', 'id', 'fk_role_permissions_permission_id_permissions', 'cascade', 'no action'],
        ['settings', 'updated_by', 'users', 'id', 'fk_settings_updated_by_users', 'set null', 'no action'],
        ['message_templates', 'updated_by', 'users', 'id', 'fk_message_templates_updated_by_users', 'set null', 'no action'],
        ['announcements', 'created_by', 'users', 'id', 'fk_announcements_created_by_users', 'no action', 'no action'],
        ['borrow_requests', 'user_id', 'users', 'id', 'fk_borrow_requests_user_id_users', 'cascade', 'no action'],
        ['borrow_requests', 'book_id', 'books', 'id', 'fk_borrow_requests_book_id_books', 'cascade', 'no action'],
        ['borrow_requests', 'reviewed_by', 'users', 'id', 'fk_borrow_requests_reviewed_by_users', 'set null', 'no action'],
        ['wishlists', 'user_id', 'users', 'id', 'fk_wishlists_user_id_users', 'cascade', 'no action'],
        ['wishlists', 'book_id', 'books', 'id', 'fk_wishlists_book_id_books', 'cascade', 'no action'],
        ['notifications', 'user_id', 'users', 'id', 'fk_notifications_user_id_users', 'cascade', 'no action'],
        ['notifications', 'loan_id', 'loans', 'id', 'fk_notifications_loan_id_loans', 'set null', 'no action'],
        ['login_history', 'user_id', 'users', 'id', 'fk_login_history_user_id_users', 'set null', 'no action'],
        ['user_sessions', 'user_id', 'users', 'id', 'fk_user_sessions_user_id_users', 'cascade', 'no action'],
        ['backup_jobs', 'created_by', 'users', 'id', 'fk_backup_jobs_created_by_users', 'set null', 'no action'],
        ['two_factor_recovery_codes', 'user_id', 'users', 'id', 'fk_two_factor_recovery_codes_user_id_users', 'cascade', 'no action'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->foreignKeys as [$from, $column, $to, $toColumn, $name, $onDelete, $onUpdate]) {
            if ($this->hasForeignKey($from, $name)) {
                continue;
            }

            Schema::table($from, function (Blueprint $table) use ($column, $to, $toColumn, $name, $onDelete, $onUpdate) {
                $table->foreign($column, $name)
                    ->references($toColumn)
                    ->on($to)
                    ->onDelete($onDelete)
                    ->onUpdate($onUpdate);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (array_reverse($this->foreignKeys) as [$from, , , , $name]) {
            if ($this->hasForeignKey($from, $name)) {
                Schema::table($from, function (Blueprint $table) use ($name) {
                    $table->dropForeign($name);
                });
            }
        }
    }

    private function hasForeignKey(string $table, string $name): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            if ($foreignKey['name'] === $name) {
                return true;
            }
        }

        return false;
    }
};
