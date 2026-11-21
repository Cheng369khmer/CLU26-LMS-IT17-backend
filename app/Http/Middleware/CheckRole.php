<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * ពិនិត្យសិទ្ធិប្រើប្រាស់តាម Role និងស្ថានភាពគណនី
     * របៀបប្រើក្នុង routes/api.php: ->middleware(['auth:sanctum', 'role:admin,librarian'])
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // ១. ពិនិត្យថាតើមាន Token ត្រឹមត្រូវឬអត់
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Please sign in first.',
            ], 401);
        }

        // ២. ពិនិត្យស្ថានភាពគណនី (ត្រូវតែ active ទើបអនុញ្ញាត)
        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is suspended. Please contact the library administrator.',
            ], 403);
        }

        // ៣. ទាញឈ្មោះ Role ('admin', 'librarian', 'student') តាមរយៈ $user->role_id
        $userRoleName = strtolower((string) DB::table('roles')
            ->where('id', $user->role_id)
            ->value('name'));

        if (!in_array($userRoleName, $roles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: You do not have permission to access this resource.',
            ], 403);
        }

        // ផ្ញើឈ្មោះ Role បន្តទៅ Controller ដោយមិនបាច់ Query ម្តងទៀត
        $request->attributes->set('user_role', $userRoleName);

        return $next($request);
    }
}