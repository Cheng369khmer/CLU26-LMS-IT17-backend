<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * បន្ថែម Column ដែល form សៀវភៅ (Admin/Librarian) រក្សាទុក ប៉ុន្តែអាចខ្វះក្នុងតារាង books ចាស់។
 * ដំណើរការដដែលៗបានដោយសុវត្ថិភាព៖ បន្ថែមតែ Column ណាដែលមិនទាន់មាន។
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $missing = fn (string $column): bool => !Schema::hasColumn('books', $column);

            if ($missing('author')) {
                $table->string('author')->nullable();
            }
            if ($missing('publisher')) {
                $table->string('publisher')->nullable();
            }
            if ($missing('published_year')) {
                $table->unsignedSmallInteger('published_year')->nullable();
            }
            if ($missing('description')) {
                $table->text('description')->nullable();
            }
            if ($missing('shelf_location')) {
                $table->string('shelf_location', 100)->nullable();
            }
            if ($missing('cover_image')) {
                $table->string('cover_image')->nullable();
            }
            if ($missing('total_copies')) {
                $table->unsignedInteger('total_copies')->default(1);
            }
            if ($missing('available_copies')) {
                $table->unsignedInteger('available_copies')->default(1);
            }
        });
    }

    public function down(): void
    {
        // មិនលុប Column ត្រឡប់វិញ ព្រោះមិនអាចដឹងថា Column ណាមានស្រាប់មុន migration នេះ
        // (ការលុបអាចបំផ្លាញទិន្នន័យពិត)។
    }
};
