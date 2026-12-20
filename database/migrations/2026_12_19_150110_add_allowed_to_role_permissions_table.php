<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->smallIncrements('id');
                $table->string('module', 40);
                $table->string('action', 20);
                $table->unique(['module', 'action']);
            });
        }

        if (! Schema::hasTable('role_permissions')) {
            Schema::create('role_permissions', function (Blueprint $table) {
                $table->unsignedTinyInteger('role_id');
                $table->unsignedSmallInteger('permission_id');
                $table->boolean('allowed')->default(false);
                $table->primary(['role_id', 'permission_id']);
            });
        } elseif (! Schema::hasColumn('role_permissions', 'allowed')) {
            Schema::table('role_permissions', function (Blueprint $table) {
                $table->boolean('allowed')->default(false)->after('permission_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('role_permissions') && Schema::hasColumn('role_permissions', 'allowed')) {
            Schema::table('role_permissions', function (Blueprint $table) {
                $table->dropColumn('allowed');
            });
        }
    }
};