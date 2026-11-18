<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Each column is checked first, so it is safe even if the SQL script was already run in phpMyAdmin.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'student_id')) {
                $table->string('student_id', 20)->nullable()->unique()->after('email');
            }
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 20)->nullable()->after('email');
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 20)->default('student'); // student | library | admin
            }
            if (! Schema::hasColumn('users', 'avatar')) {
                $table->string('avatar')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['student_id', 'phone', 'role', 'avatar'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    if ($column === 'student_id') {
                        $table->dropUnique(['student_id']);
                    }
                    $table->dropColumn($column);
                }
            }
        });
    }
};
