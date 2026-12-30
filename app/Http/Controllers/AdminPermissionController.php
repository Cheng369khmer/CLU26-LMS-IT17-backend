<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdminPermissionController extends Controller
{
    private const MODULES = [
        ['key' => 'user_management', 'label' => 'User management', 'module' => 'users', 'action' => 'manage'],
        ['key' => 'roles_permissions', 'label' => 'Roles & permissions', 'module' => 'roles', 'action' => 'manage'],
        ['key' => 'catalog_inventory', 'label' => 'Catalog & inventory', 'module' => 'catalog', 'action' => 'manage'],
        ['key' => 'borrowing_returns', 'label' => 'Borrowing & returns', 'module' => 'circulation', 'action' => 'manage'],
        ['key' => 'browse_library', 'label' => 'Browse library', 'module' => 'library', 'action' => 'view'],
        ['key' => 'reports_analytics', 'label' => 'Reports & analytics', 'module' => 'reports', 'action' => 'view'],
        ['key' => 'announcements', 'label' => 'Announcements', 'module' => 'announcements', 'action' => 'manage'],
        ['key' => 'system_settings', 'label' => 'System settings', 'module' => 'settings', 'action' => 'manage'],
    ];

    private const ROLE_IDS = [
        'admin' => 1,
        'librarian' => 2,
        'student' => 3,
    ];

    public function index(): JsonResponse
    {
        $this->ensurePermissionsSeeded();

        $rows = DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->select('role_permissions.role_id', 'permissions.module', 'permissions.action', 'role_permissions.allowed')
            ->get();

        $keyByModuleAction = [];
        foreach (self::MODULES as $m) {
            $keyByModuleAction["{$m['module']}.{$m['action']}"] = $m['key'];
        }

        $rolesMatrix = [
            'admin' => [],
            'librarian' => [],
            'student' => [],
        ];

        foreach (self::ROLE_IDS as $roleName => $roleId) {
            foreach (self::MODULES as $m) {
                $rolesMatrix[$roleName][$m['key']] = $roleName === 'admin';
            }
        }

        foreach ($rows as $row) {
            $roleName = array_search((int) $row->role_id, self::ROLE_IDS, true);
            $modKey = $keyByModuleAction["{$row->module}.{$row->action}"] ?? null;
            if ($roleName && $modKey) {
                $rolesMatrix[$roleName][$modKey] = $roleName === 'admin' ? true : (bool) $row->allowed;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'modules' => self::MODULES,
                'counts' => DB::table('users')->selectRaw('role_id, COUNT(*) as total')->groupBy('role_id')->pluck('total', 'role_id'),
                'roles' => $rolesMatrix,
                'workflows' => [
                    'admin' => ['user_management', 'roles_permissions', 'announcements', 'system_settings'],
                    'librarian' => ['catalog_inventory', 'borrowing_returns', 'browse_library', 'reports_analytics'],
                    'student' => ['browse_library'],
                ],
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'roles' => ['required', 'array'],
            'roles.librarian' => ['required', 'array'],
            'roles.student' => ['required', 'array'],
        ]);

        $this->ensurePermissionsSeeded();

        $permIdMap = DB::table('permissions')
            ->get()
            ->mapWithKeys(fn ($p) => ["{$p->module}.{$p->action}" => (int) $p->id]);

        DB::transaction(function () use ($validated, $permIdMap, $request): void {
            foreach (['librarian', 'student'] as $roleName) {
                $roleId = self::ROLE_IDS[$roleName];
                $roleInput = $validated['roles'][$roleName] ?? [];

                foreach (self::MODULES as $m) {
                    $permId = $permIdMap["{$m['module']}.{$m['action']}"] ?? null;
                    if (! $permId) {
                        continue;
                    }

                    $allowed = (bool) ($roleInput[$m['key']] ?? false);

                    DB::table('role_permissions')->updateOrInsert(
                        ['role_id' => $roleId, 'permission_id' => $permId],
                        ['allowed' => $allowed]
                    );
                }

                Cache::forget("role_perms:{$roleId}");
            }

            if (DB::getSchemaBuilder()->hasTable('activity_logs')) {
                DB::table('activity_logs')->insert([
                    'user_id' => $request->user()?->id,
                    'action' => 'permissions.matrix.updated',
                    'entity' => 'role_permissions',
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            }
        });

        return $this->index();
    }

    private function ensurePermissionsSeeded(): void
    {
        foreach (self::MODULES as $m) {
            DB::table('permissions')->insertOrIgnore([
                'module' => $m['module'],
                'action' => $m['action'],
            ]);
        }
    }
}