<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('borrow_block_reason')->nullable());
        Schema::table('reservations', fn (Blueprint $t) => $t->string('reject_reason')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('borrow_block_reason'));
        Schema::table('reservations', fn (Blueprint $t) => $t->dropColumn('reject_reason'));
    }
};
