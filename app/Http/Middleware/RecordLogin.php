<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecordLogin
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $email = substr((string) $request->input('email'), 0, 150);

        DB::table('login_history')->insert([
            'user_id' => DB::table('users')->where('email', $email)->value('id'),
            'email_attempted' => $email,
            'ip_address' => (string) $request->ip(),
            'status' => $response->getStatusCode() < 300 ? 'success' : 'failed',
        ]);

        return $response;
    }
}
