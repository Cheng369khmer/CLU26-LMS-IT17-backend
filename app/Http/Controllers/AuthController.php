<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** POST /api/register */
    public function register(Request $request): JsonResponse
    {
        // Request field names are unchanged (name, student_id) so the frontend does not need to change.
        // Max lengths follow the new columns: users.full_name = 100, users.email = 150.
        $data = $request->validate([
            'name'       => ['required', 'string', 'min:2', 'max:100'],
            'email'      => ['required', 'email', 'max:150', 'unique:users,email'],
            'student_id' => ['required', 'regex:/^[A-Za-z0-9-]{6,20}$/', 'unique:students,student_card_no'],
            'phone'      => ['required', 'regex:/^0\d{8,9}$/'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // `role_id` is never taken from the request: the database default (3) makes every new account a student.
        // The user row and the student row are created together, or not at all.
        DB::transaction(function () use ($data) {
            $user = User::create([
                'full_name'     => $data['name'],
                'email'         => $data['email'],
                'phone'         => $data['phone'],
                'password_hash' => $data['password'], // hashed automatically by the User model cast
            ]);

            $user->student()->create([
                'student_card_no' => $data['student_id'],
            ]);
        });

        return response()->json(['message' => 'Account created'], 201);
    }

    /** POST /api/login  ->  { token, user } */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password_hash)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials'],
            ]);
        }

        // Checked after the password, so a wrong password never reveals whether the account is locked.
        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'email' => ['This account is not active'],
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'token' => $user->createToken('auth')->plainTextToken,
            'user'  => $this->publicUser($user),
        ]);
    }

    /** POST /api/logout (needs Bearer token) */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }

    /** GET /api/me (needs Bearer token) */
    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->publicUser($request->user())]);
    }

    private function publicUser(User $user): array
    {
        $user->loadMissing('role');

        // Same keys as before, so the frontend keeps working.
        return [
            'id'     => $user->id,
            'name'   => $user->full_name,
            'email'  => $user->email,
            'role'   => $user->role?->name, // 'admin' | 'librarian' | 'student'
            'avatar' => null,               // the new schema has no avatar column
        ];
    }
}