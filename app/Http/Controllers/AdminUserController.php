<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Admin-only user management for /api/admin/users.
 *
 * Roles (table `roles`): 1 = admin, 2 = librarian, 3 = student.
 * Protected by: auth:sanctum + role:admin (see routes/api.php).
 */
class AdminUserController extends Controller
{
    public const ROLE_ADMIN = 1;
    public const ROLE_LIBRARIAN = 2;
    public const ROLE_STUDENT = 3;

    /** Allowed values for users.status. Match this to your column (see SHOW COLUMNS). */
    public const STATUSES = ['active', 'inactive'];

    /** GET /api/admin/users */
    /** GET /api/admin/users */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search'   => ['nullable', 'string', 'max:100'],
            'role_id'  => ['nullable', 'integer', Rule::exists('roles', 'id')],
            'status'   => ['nullable', Rule::in(self::STATUSES)],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        $query = User::query()->with(['role', 'student'])->orderByDesc('id');

        if (!empty($filters['search'])) {
            $term = '%' . addcslashes($filters['search'], '%_\\') . '%';
            $query->where(function ($q) use ($term) {
                $q->where('full_name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhereHas('student', fn ($s) => $s->where('student_card_no', 'like', $term));
            });
        }

        if (!empty($filters['role_id'])) {
            $query->where('role_id', $filters['role_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $page = $query->paginate($filters['per_page'] ?? 15);

        $rawCounts = User::query()
            ->select('role_id', DB::raw('COUNT(*) AS total'))
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        $counts = [
            (string) self::ROLE_ADMIN     => (int) ($rawCounts[self::ROLE_ADMIN] ?? 0),
            (string) self::ROLE_LIBRARIAN => (int) ($rawCounts[self::ROLE_LIBRARIAN] ?? 0),
            (string) self::ROLE_STUDENT   => (int) ($rawCounts[self::ROLE_STUDENT] ?? 0),
        ];

        return response()->json([
            'data'   => $page->getCollection()->map(fn (User $u) => $this->present($u))->values(),
            'meta'   => [
                'page'      => $page->currentPage(),
                'per_page'  => $page->perPage(),
                'total'     => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'counts' => $counts,
        ]);
    }

    /** GET /api/admin/users/{user} */
    public function show(User $user): JsonResponse
    {
        return response()->json(['data' => $this->present($user->load(['role', 'student']))]);
    }

    /** POST /api/admin/users */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'min:2', 'max:100'],
            'email'      => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone'      => ['required', 'regex:/^0\d{8,9}$/'],
            'role_id'    => ['required', 'integer', Rule::exists('roles', 'id')],
            'status'     => ['nullable', Rule::in(self::STATUSES)],
            'student_id' => [
                'nullable',
                'required_if:role_id,' . self::ROLE_STUDENT,
                'regex:/^[A-Za-z0-9-]{6,20}$/',
                'unique:students,student_card_no',
            ],
            'password'   => ['required', 'string', 'min:8', 'max:100'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = new User();
            // role_id / status are not mass-assignable on purpose, so set them explicitly.
            $user->forceFill([
                'full_name'     => $data['name'],
                'email'         => $data['email'],
                'phone'         => $data['phone'],
                'password_hash' => Hash::make($data['password']),
                'role_id'       => (int) $data['role_id'],
                'status'        => $data['status'] ?? 'active',
            ])->save();

            if ((int) $data['role_id'] === self::ROLE_STUDENT) {
                Student::create([
                    'user_id'         => $user->id,
                    'student_card_no' => $data['student_id'],
                ]);
            }

            return $user;
        });

        return response()->json(
            ['data' => $this->present($user->load(['role', 'student']))],
            201
        );
    }

    /** PUT /api/admin/users/{user} */
    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name'       => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'email'      => ['sometimes', 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone'      => ['sometimes', 'required', 'regex:/^0\d{8,9}$/'],
            'role_id'    => ['sometimes', 'required', 'integer', Rule::exists('roles', 'id')],
            'status'     => ['sometimes', 'required', Rule::in(self::STATUSES)],
            'student_id' => [
                'nullable',
                'regex:/^[A-Za-z0-9-]{6,20}$/',
                Rule::unique('students', 'student_card_no')->ignore($user->id, 'user_id'),
            ],
            'password'   => ['nullable', 'string', 'min:8', 'max:100'],
        ]);

        $actor     = $request->user();
        $newRole   = (int) ($data['role_id'] ?? $user->role_id);
        $newStatus = $data['status'] ?? $user->status;

        $losesAdminAccess = (int) $user->role_id === self::ROLE_ADMIN
            && ($newRole !== self::ROLE_ADMIN || $newStatus !== 'active');

        // 1) Nobody can lock themselves out.
        if ($actor->is($user) && ($newRole !== self::ROLE_ADMIN || $newStatus !== 'active')) {
            throw ValidationException::withMessages([
                'role_id' => 'You cannot change your own role or deactivate your own account.',
            ]);
        }

        // 2) There must always be at least one active admin.
        if ($losesAdminAccess && $this->activeAdminCount() <= 1) {
            throw ValidationException::withMessages([
                'role_id' => 'At least one active admin is required.',
            ]);
        }

        // 3) Switching to student needs a student card number.
        if ($newRole === self::ROLE_STUDENT && empty($data['student_id']) && !$user->student()->exists()) {
            throw ValidationException::withMessages([
                'student_id' => 'A student ID is required for the student role.',
            ]);
        }

        $securityChanged = $newRole !== (int) $user->role_id
            || $newStatus !== $user->status
            || !empty($data['password']);

        DB::transaction(function () use ($data, $user, $newRole, $newStatus) {
            $attrs = [
                'full_name' => $data['name']  ?? $user->full_name,
                'email'     => $data['email'] ?? $user->email,
                'phone'     => $data['phone'] ?? $user->phone,
                'role_id'   => $newRole,
                'status'    => $newStatus,
            ];

            if (!empty($data['password'])) {
                $attrs['password_hash'] = Hash::make($data['password']);
            }

            $user->forceFill($attrs)->save();

            if (!empty($data['student_id'])) {
                Student::updateOrCreate(
                    ['user_id' => $user->id],
                    ['student_card_no' => $data['student_id']]
                );
            }
        });

        // Role, status or password changed: end old sessions so the change applies immediately.
        if ($securityChanged) {
            $this->revokeTokens($request, $user);
        }

        return response()->json(['data' => $this->present($user->fresh(['role', 'student']))]);
    }

    private function activeAdminCount(): int
    {
        return User::where('role_id', self::ROLE_ADMIN)->where('status', 'active')->count();
    }

    /** Delete the user's API tokens (keeps the token in use when an admin edits themselves). */
    private function revokeTokens(Request $request, User $user): void
    {
        $tokens = $user->tokens();

        if ($request->user()->is($user)) {
            $currentId = data_get($request->user()->currentAccessToken(), 'id');
            if ($currentId) {
                $tokens->where('id', '!=', $currentId);
            }
        }

        $tokens->delete();
    }

    private function present(User $u): array
    {
        return [
            'id'            => $u->id,
            'name'          => $u->full_name,
            'email'         => $u->email,
            'phone'         => $u->phone,
            'role_id'       => (int) $u->role_id,
            'role'          => $u->role?->name,
            'status'        => $u->status,
            'student_id'    => $u->student?->student_card_no,
            'last_login_at' => $u->last_login_at,
            'created_at'    => $u->created_at,
        ];
    }
}
