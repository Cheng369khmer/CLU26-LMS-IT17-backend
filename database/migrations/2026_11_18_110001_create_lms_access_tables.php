<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LMS schema (from lms_a2.dbml): users, roles, permissions and security tables.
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
        // An old Laravel `users` table (name / password / role columns) is kept as `users_legacy_laravel`
        // instead of being dropped, exactly like STEP 0 in lms_a2.sql.
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'full_name')) {
            if (Schema::hasTable('users_legacy_laravel')) {
                throw new \RuntimeException('Both the old `users` table and `users_legacy_laravel` exist. Rename or drop one of them first.');
            }
            Schema::rename('users', 'users_legacy_laravel');
        }

        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->tinyInteger('id', true);
                $table->string('name', 30);
                $table->unique(['name'], 'roles_unique_0');
            });
        }

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->tinyInteger('role_id')->default(3);
                $table->string('full_name', 100);
                $table->string('email', 150);
                $table->string('phone', 20);
                $table->string('password_hash', 255);
                $table->enum('status', ['active', 'locked', 'deleted'])->default('active');
                $table->tinyInteger('failed_logins')->default(0);
                $table->dateTime('last_login_at')->nullable();
                // 2FA (TOTP authenticator app). two_factor_secret is stored encrypted.
                $table->boolean('two_factor_enabled')->default(false);
                $table->string('two_factor_secret', 255)->nullable();
                $table->dateTime('two_factor_confirmed_at')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->unique(['email'], 'users_unique_0');
            });
        }

        if (! Schema::hasTable('students')) {
            Schema::create('students', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('user_id');
                $table->string('student_card_no', 20);
                $table->string('faculty', 100)->nullable();
                $table->tinyInteger('year_of_study')->nullable();
                $table->unique(['user_id'], 'students_unique_0');
                $table->unique(['student_card_no'], 'students_unique_1');
            });
        }

        if (! Schema::hasTable('password_resets')) {
            Schema::create('password_resets', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('user_id');
                $table->char('token_hash', 64);
                $table->dateTime('expires_at');
                $table->dateTime('used_at')->nullable();
            });
        }

        // Roles & permissions matrix (SCR-30, FR-ADM-03)
        // module: dashboard, books, members, circulation, fines, reports,
        // digital_books, users, roles, audit_log, settings
        // action: view, create, edit, delete
        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->smallInteger('id', true);
                $table->string('module', 40);
                $table->string('action', 20);
                $table->unique(['module', 'action'], 'permissions_unique_0');
            });
        }

        if (! Schema::hasTable('role_permissions')) {
            Schema::create('role_permissions', function (Blueprint $table) {
                $table->tinyInteger('role_id');
                $table->smallInteger('permission_id');
                $table->primary(['role_id', 'permission_id']);
            });
        }

        // Active sessions with Revoke (SCR-32)
        if (! Schema::hasTable('user_sessions')) {
            Schema::create('user_sessions', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('user_id');
                $table->char('token_hash', 64);
                $table->string('ip_address', 45)->nullable();
                $table->string('device', 100)->nullable();
                $table->dateTime('last_active_at')->useCurrent();
                $table->dateTime('expires_at');
                $table->dateTime('revoked_at')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->unique(['token_hash'], 'user_sessions_unique_0');
                $table->index(['user_id', 'revoked_at'], 'user_sessions_active_idx');
            });
        }

        // Login history (SCR-32, FR-ADM-05). user_id is null for unknown emails
        if (! Schema::hasTable('login_history')) {
            Schema::create('login_history', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('user_id')->nullable();
                $table->string('email_attempted', 150)->nullable();
                $table->string('ip_address', 45);
                $table->string('device', 100)->nullable();
                $table->string('location', 100)->nullable();
                $table->enum('status', ['success', 'failed', 'blocked']);
                $table->boolean('two_factor_used')->default(false);
                $table->dateTime('created_at')->useCurrent();
                $table->index(['created_at'], 'login_history_created_idx');
                $table->index(['user_id', 'created_at'], 'login_history_user_idx');
            });
        }

        // 2FA recovery codes (SCR-01, SCR-27). 8 one-time codes per user, stored hashed
        if (! Schema::hasTable('two_factor_recovery_codes')) {
            Schema::create('two_factor_recovery_codes', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('user_id');
                $table->char('code_hash', 64);
                $table->dateTime('used_at')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->unique(['user_id', 'code_hash'], 'two_factor_recovery_codes_unique_0');
            });
        }

        // activity_logs = Audit Log. old_values / new_values added for the
        // Before / After drawer on screen SCR-31.
        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('user_id')->nullable();
                $table->string('action', 50);
                $table->string('entity', 50)->nullable();
                $table->bigInteger('entity_id')->nullable();
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->index(['created_at'], 'activity_logs_created_idx');
                $table->index(['user_id', 'created_at'], 'activity_logs_user_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('two_factor_recovery_codes');
        Schema::dropIfExists('login_history');
        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('password_resets');
        Schema::dropIfExists('students');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
    }
};
