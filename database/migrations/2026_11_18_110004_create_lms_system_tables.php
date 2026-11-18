<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LMS schema (from lms_a2.dbml): settings, announcements, backup and contact tables.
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
        // System settings (SCR-33, FR-ADM-06) : one row per business rule
        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->smallInteger('id', true);
                $table->string('setting_key', 60);
                $table->string('setting_value', 255);
                $table->string('value_type', 20)->default('int');
                $table->string('description', 255)->nullable();
                $table->bigInteger('updated_by')->nullable();
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->unique(['setting_key'], 'settings_unique_0');
            });
        }

        // Opening hours (SCR-33 tab Opening hours) : weekday 1 = Monday
        if (! Schema::hasTable('opening_hours')) {
            Schema::create('opening_hours', function (Blueprint $table) {
                $table->tinyInteger('id', true);
                $table->tinyInteger('weekday');
                $table->boolean('is_open')->default(true);
                $table->time('open_time')->nullable();
                $table->time('close_time')->nullable();
                $table->unique(['weekday'], 'opening_hours_unique_0');
            });
        }

        // Message templates (SCR-33 tab Message templates)
        if (! Schema::hasTable('message_templates')) {
            Schema::create('message_templates', function (Blueprint $table) {
                $table->smallInteger('id', true);
                $table->string('code', 50);
                $table->enum('channel', ['email', 'notification'])->default('email');
                $table->string('subject', 150)->nullable();
                $table->text('body');
                $table->bigInteger('updated_by')->nullable();
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->unique(['code'], 'message_templates_unique_0');
            });
        }

        // Academic years (SCR-33 tab Academic year)
        if (! Schema::hasTable('academic_years')) {
            Schema::create('academic_years', function (Blueprint $table) {
                $table->smallInteger('id', true);
                $table->string('name', 20);
                $table->date('start_date');
                $table->date('end_date');
                $table->boolean('is_current')->default(false);
                $table->unique(['name'], 'academic_years_unique_0');
            });
        }

        // Announcements (SCR-03, SCR-18, SCR-35)
        if (! Schema::hasTable('announcements')) {
            Schema::create('announcements', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->string('title', 200);
                $table->text('body');
                $table->enum('audience', ['all', 'student', 'librarian'])->default('all');
                $table->enum('status', ['draft', 'scheduled', 'published'])->default('draft');
                $table->dateTime('starts_at')->nullable();
                $table->dateTime('ends_at')->nullable();
                $table->bigInteger('created_by');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        // Backup history (SCR-28, SCR-34). Auto backups keep 30 days (NFR-08)
        if (! Schema::hasTable('backup_jobs')) {
            Schema::create('backup_jobs', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->enum('type', ['auto', 'manual'])->default('auto');
                $table->enum('status', ['running', 'success', 'failed'])->default('running');
                $table->string('file_path', 255)->nullable();
                $table->bigInteger('size_bytes')->nullable();
                $table->string('error_message', 255)->nullable();
                $table->bigInteger('created_by')->nullable();
                $table->dateTime('started_at')->useCurrent();
                $table->dateTime('finished_at')->nullable();
            });
        }

        if (! Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->string('name', 100);
                $table->string('email', 150);
                $table->string('subject', 150)->nullable();
                $table->text('message');
                $table->enum('status', ['new', 'replied', 'closed'])->default('new');
                $table->dateTime('created_at')->useCurrent();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('backup_jobs');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('message_templates');
        Schema::dropIfExists('opening_hours');
        Schema::dropIfExists('settings');
    }
};
