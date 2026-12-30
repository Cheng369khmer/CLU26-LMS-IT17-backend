<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Times of each loan action, stored in Phnom Penh time. Old rows stay empty on purpose. */
    public function up(): void
    {
        foreach (['issued_at', 'renewed_at', 'returned_at'] as $column) {
            if (! Schema::hasColumn('loans', $column)) {
                Schema::table('loans', fn (Blueprint $table) => $table->dateTime($column)->nullable());
            }
        }
    }

    public function down(): void
    {
        Schema::table('loans', fn (Blueprint $table) => $table->dropColumn(['issued_at', 'renewed_at', 'returned_at']));
    }
};
