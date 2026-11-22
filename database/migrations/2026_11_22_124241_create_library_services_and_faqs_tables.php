<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('library_services')) {
            Schema::create('library_services', function (Blueprint $table) {
                $table->id();
                $table->string('title_en', 150);
                $table->string('title_km', 150);
                $table->text('description_en');
                $table->text('description_km');
                $table->string('icon', 40)->default('book');
                $table->string('color', 20)->default('#8a1538');
                $table->string('link_to', 150)->default('/physical-books');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('library_faqs')) {
            Schema::create('library_faqs', function (Blueprint $table) {
                $table->id();
                $table->string('question_en', 255);
                $table->string('question_km', 255);
                $table->text('answer_en');
                $table->text('answer_km');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('library_settings')) {
            Schema::table('library_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('library_settings', 'weekday_hours')) {
                    $table->string('weekday_hours', 100)->default('7:30 AM – 8:00 PM');
                }
                if (!Schema::hasColumn('library_settings', 'saturday_hours')) {
                    $table->string('saturday_hours', 100)->default('8:00 AM – 5:00 PM');
                }
                if (!Schema::hasColumn('library_settings', 'sunday_hours')) {
                    $table->string('sunday_hours', 100)->default('Closed');
                }
                if (!Schema::hasColumn('library_settings', 'contact_email')) {
                    $table->string('contact_email', 150)->default('library@clu.edu.kh');
                }
                if (!Schema::hasColumn('library_settings', 'renew_max')) {
                    $table->unsignedInteger('renew_max')->default(2);
                }
                if (!Schema::hasColumn('library_settings', 'renew_days')) {
                    $table->unsignedInteger('renew_days')->default(7);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('library_faqs');
        Schema::dropIfExists('library_services');
    }
};