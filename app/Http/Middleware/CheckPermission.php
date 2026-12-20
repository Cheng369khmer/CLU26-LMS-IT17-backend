<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * ប្រើក្នុង routes/api.php: ->middleware(['auth:sanctum', 'role:admin', 'permission:users.manage'])
     */
    public function handle(Request $request, Closure $next, string $permissionKey): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Please sign in first.',
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is not active.',
            ], 403);
        }

        $roleId = (int) $user->role_id;

        // Admin (role_id = 1) មានសិទ្ធិពេញលើប្រព័ន្ធ (ការពារកុំឱ្យចាក់សោខ្លួនឯង)
        if ($roleId === 1) {
            return $next($request);
        }

        [$module, $action] = array_pad(explode('.', $permissionKey, 2), 2, 'view');

        $allowedKeys = Cache::remember("role_perms:{$roleId}", 60, function () use ($roleId): array {
            return DB::table('role_permissions')
                ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                ->where('role_permissions.role_id', $roleId)
                ->where('role_permissions.allowed', true)
                ->selectRaw("CONCAT(permissions.module, '.', permissions.action) AS perm_key")
                ->pluck('perm_key')
                ->all();
        });

        if (! in_array("{$module}.{$action}", $allowedKeys, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: missing required permission.',
            ], 403);
        }

        return $next($request);
    }
}