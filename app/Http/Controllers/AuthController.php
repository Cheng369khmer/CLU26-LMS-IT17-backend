<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AuthController extends Controller
{
    /**
     * ចុះឈ្មោះគណនីនិស្សិតថ្មី (POST /api/register)
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'min:2', 'max:150'],
            'email'      => ['required', 'email', 'max:150', 'unique:users,email'],
            'student_id' => ['nullable', 'string', 'max:30'],
            'phone'      => ['nullable', 'string', 'max:20'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            // ទាញយក ID របស់ Role 'student' ពីតារាង roles (Default = 3)
            $studentRoleId = DB::table('roles')
                ->where('name', 'student')
                ->value('id') ?? 3;

            $newUser = User::create([
                'role_id'       => $studentRoleId,
                'full_name'     => trim($validated['name']),
                'email'         => strtolower(trim($validated['email'])),
                'phone'         => $validated['phone'] ?? null,
                'password_hash' => Hash::make($validated['password']),
                'status'        => 'active',
            ]);

            // ប្រសិនបើមានតារាង members សម្រាប់ផ្ទុកលេខកាតនិស្សិត (student_id)
            if (!empty($validated['student_id']) && Schema::hasTable('members')) {
                $memberData = ['user_id' => $newUser->id];
                if (Schema::hasColumn('members', 'student_code')) {
                    $memberData['student_code'] = strtoupper(trim($validated['student_id']));
                } elseif (Schema::hasColumn('members', 'membership_number')) {
                    $memberData['membership_number'] = strtoupper(trim($validated['student_id']));
                }
                if (Schema::hasColumn('members', 'created_at')) {
                    $memberData['created_at'] = now();
                    $memberData['updated_at'] = now();
                }
                DB::table('members')->insert($memberData);
            }

            return $newUser;
        });

        return response()->json([
            'success' => true,
            'message' => 'Account created successfully.',
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->full_name,
                'email' => $user->email,
                'role'  => 'student',
            ],
        ], 201);
    }

    /**
     * ចូលប្រើប្រាស់ប្រព័ន្ធ និងបង្កើត Sanctum Token (POST /api/login)
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower(trim($credentials['email'])))->first();

        // ១. ពិនិត្យអ៊ីមែល និងពាក្យសម្ងាត់ជាមួយ Column 'password_hash'
        if (!$user || !Hash::check($credentials['password'], $user->password_hash)) {
            if ($user) {
                $user->increment('failed_logins');
            }
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 422);
        }

        // ២. ពិនិត្យស្ថានភាពគណនី (មិនឱ្យគណនី suspended ចូលប្រើ)
        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is suspended. Please contact the library administrator.',
            ], 403);
        }

        // ៣. ទាញឈ្មោះ Role ('admin', 'librarian', 'student') ពីតារាង roles
        $roleName = strtolower((string) (DB::table('roles')->where('id', $user->role_id)->value('name') ?? 'student'));

        // ៤. បង្កើត Bearer Token ថ្មី និងកត់ត្រាម៉ោង Login ចុងក្រោយ
        $token = $user->createToken('clu-lms-token')->plainTextToken;
        $user->update([
            'last_login_at' => now(),
            'failed_logins' => 0,
        ]);

        return response()->json([
            'success' => true,
            'token'   => $token,
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->full_name,
                'email' => $user->email,
                'role'  => $roleName,
            ],
        ]);
    }

    /**
     * ទាញព័ត៌មាន User ដែលកំពុង Login តាម Token (GET /api/me)
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $roleName = strtolower((string) (DB::table('roles')->where('id', $user->role_id)->value('name') ?? 'student'));

        return response()->json([
            'success' => true,
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->full_name,
                'email' => $user->email,
                'role'  => $roleName,
            ],
        ]);
    }

    /**
     * ចាកចេញពីប្រព័ន្ធ និងលុប Token បច្ចុប្បន្នចោល (POST /api/logout)
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }
}