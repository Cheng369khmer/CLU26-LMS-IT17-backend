<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditLogController extends Controller
{
    /** GET /api/admin/audit-logs */
    public function index(): JsonResponse
    {
        if (! Schema::hasTable('activity_logs')) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $logs = DB::table('activity_logs as a')
            ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->orderByDesc('a.created_at')
            ->limit(500)
            ->get([
                'a.action',
                'a.entity',
                'a.ip_address',
                'a.created_at',
                'u.full_name as user_name',
            ]);

        return response()->json(['success' => true, 'data' => $logs]);
    }
}