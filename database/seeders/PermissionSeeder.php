<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Seeds `permissions` and `role_permissions` to MATCH AdminPermissionController::MODULES
 * (same module + action pairs), so the Permission Matrix card shows real data.
 * Safe to run many times (no duplicates).
 *
 * Roles: 1 = admin, 2 = librarian, 3 = student
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // [module, action] per matrix key  (must equal AdminPermissionController::MODULES)
        $perms = [
            'user_management'   => ['users', 'manage'],
            'roles_permissions' => ['roles', 'manage'],
            'catalog_inventory' => ['catalog', 'manage'],
            'borrowing_returns' => ['circulation', 'manage'],
            'browse_library'    => ['library', 'view'],
            'reports_analytics' => ['reports', 'view'],
            'announcements'     => ['announcements', 'manage'],
            'system_settings'   => ['settings', 'manage'],
        ];

        // Default allowed keys per role
        $defaults = [
            1 => array_keys($perms), // admin: everything
            2 => ['catalog_inventory', 'borrowing_returns', 'browse_library', 'reports_analytics'], // librarian
            3 => ['browse_library'], // student
        ];

        DB::transaction(function () use ($perms, $defaults) {
            $ids = [];
            foreach ($perms as $key => [$module, $action]) {
                $row = DB::table('permissions')
                    ->where('module', $module)
                    ->where('action', $action)
                    ->first();

                $ids[$key] = $row
                    ? (int) $row->id
                    : (int) DB::table('permissions')->insertGetId(['module' => $module, 'action' => $action]);
            }

            foreach ($defaults as $roleId => $allowedKeys) {
                foreach ($perms as $key => $_) {
                    DB::table('role_permissions')->updateOrInsert(
                        ['role_id' => $roleId, 'permission_id' => $ids[$key]],
                        ['allowed' => in_array($key, $allowedKeys, true) ? 1 : 0]
                    );
                }
                Cache::forget("role_perms:{$roleId}");
            }
        });
    }
}