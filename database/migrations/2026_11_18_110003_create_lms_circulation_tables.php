<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LMS schema (from lms_a2.dbml): borrowing, reservation, fine and notification tables.
 * Each table is created only if it does not exist yet, so this is safe on a database
 * that was already built with lms_a2.sql in phpMyAdmin.
 * Foreign keys are added later, in 2026_11_18_110005_add_lms_foreign_keys.php.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('loans')) {
            Schema::create('loans', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('user_id');
                $table->bigInteger('copy_id');
                $table->date('loan_date');
                $table->date('due_date');
                $table->date('return_date')->nullable();
                $table->enum('status', ['active', 'returned', 'overdue'])->default('active');
                $table->tinyInteger('renew_count')->default(0);
                $table->bigInteger('handled_by')->nullable();
            });
        }

        if (! Schema::hasTable('reservations')) {
            Schema::create('reservations', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('user_id');
                $table->bigInteger('book_id');
                $table->enum('status', ['waiting', 'ready', 'cancelled', 'fulfilled'])->default('waiting');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('expires_at')->nullable();
                $table->index(['user_id', 'book_id', 'status'], 'reservations_member_title_idx');
            });
        }

        // Borrow requests (SCR-14, SCR-20, FR-STU-03, FR-LIB-09)
        // Requested at title level; the librarian picks the copy when issuing.
        if (! Schema::hasTable('borrow_requests')) {
            Schema::create('borrow_requests', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('user_id');
                $table->bigInteger('book_id');
                $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
                $table->string('reject_reason', 255)->nullable();
                $table->bigInteger('reviewed_by')->nullable();
                $table->dateTime('reviewed_at')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->index(['user_id', 'status'], 'borrow_requests_member_idx');
            });
        }

        // fines.amount is in KHR. Daily overdue fine = settings.fine_per_day (2000).
        // Member's unpaid total is checked against settings.max_unpaid_fine (200000).
        if (! Schema::hasTable('fines')) {
            Schema::create('fines', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('user_id');
                $table->bigInteger('loan_id')->nullable();
                $table->decimal('amount', 10, 2);
                $table->string('reason', 255)->nullable();
                $table->enum('status', ['unpaid', 'paid', 'waived'])->default('unpaid');
                $table->dateTime('paid_at')->nullable();
                $table->index(['user_id', 'status'], 'fines_member_status_idx');
            });
        }

        // Wishlist (SCR-23, FR-STU-08)
        if (! Schema::hasTable('wishlists')) {
            Schema::create('wishlists', function (Blueprint $table) {
                $table->bigInteger('user_id');
                $table->bigInteger('book_id');
                $table->dateTime('created_at')->useCurrent();
                $table->primary(['user_id', 'book_id']);
            });
        }

        // Notifications (FR-LIB-10 reminders, due-soon, reservation ready)
        // type: due_soon, overdue, reservation_ready, fine_limit, announcement
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('user_id');
                $table->string('type', 40);
                $table->string('title', 150);
                $table->text('message')->nullable();
                $table->bigInteger('loan_id')->nullable();
                $table->dateTime('read_at')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->index(['user_id', 'read_at'], 'notifications_unread_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('fines');
        Schema::dropIfExists('borrow_requests');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('loans');
    }
};
