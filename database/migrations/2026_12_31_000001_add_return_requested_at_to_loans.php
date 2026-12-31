<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', fn (Blueprint $t) => $t->dateTime('return_requested_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('loans', fn (Blueprint $t) => $t->dropColumn('return_requested_at'));
    }
};
