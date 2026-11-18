<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LMS schema (from lms_a2.dbml): book catalog tables.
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
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('name_en', 100);
                $table->string('name_kh', 100)->nullable();
                $table->string('slug', 120);
                $table->string('icon', 50)->nullable();
                $table->text('description')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->unique(['slug'], 'categories_unique_0');
            });
        }

        if (! Schema::hasTable('publishers')) {
            Schema::create('publishers', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('name', 150);
                $table->unique(['name'], 'publishers_unique_0');
            });
        }

        if (! Schema::hasTable('authors')) {
            Schema::create('authors', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('name', 150);
                $table->text('bio')->nullable();
                $table->string('photo_url', 255)->nullable();
            });
        }

        if (! Schema::hasTable('books')) {
            Schema::create('books', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->string('title', 255);
                $table->string('isbn', 20)->nullable();
                $table->integer('category_id')->nullable();
                $table->integer('publisher_id')->nullable();
                $table->smallInteger('published_year')->nullable();
                $table->string('language', 30)->nullable();
                $table->smallInteger('pages')->nullable();
                $table->string('cover_url', 255)->nullable();
                $table->text('description')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->unique(['isbn'], 'books_unique_0');
            });
        }

        if (! Schema::hasTable('book_authors')) {
            Schema::create('book_authors', function (Blueprint $table) {
                $table->bigInteger('book_id');
                $table->integer('author_id');
                $table->primary(['book_id', 'author_id']);
            });
        }

        if (! Schema::hasTable('book_copies')) {
            Schema::create('book_copies', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('book_id');
                $table->string('barcode', 40);
                $table->string('shelf_location', 50)->nullable();
                $table->enum('condition_state', ['good', 'damaged', 'lost'])->default('good');
                $table->enum('status', ['available', 'borrowed', 'reserved', 'lost'])->default('available');
                $table->unique(['barcode'], 'book_copies_unique_0');
            });
        }

        if (! Schema::hasTable('digital_books')) {
            Schema::create('digital_books', function (Blueprint $table) {
                $table->bigInteger('id', true);
                $table->bigInteger('book_id')->nullable();
                $table->string('title', 255);
                $table->string('file_url', 255);
                $table->enum('file_type', ['pdf', 'epub'])->default('pdf');
                $table->string('cover_url', 255)->nullable();
                $table->enum('access_level', ['public', 'members'])->default('members');
                $table->dateTime('created_at')->useCurrent();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('digital_books');
        Schema::dropIfExists('book_copies');
        Schema::dropIfExists('book_authors');
        Schema::dropIfExists('books');
        Schema::dropIfExists('authors');
        Schema::dropIfExists('publishers');
        Schema::dropIfExists('categories');
    }
};
