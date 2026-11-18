<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// Matches the `users` table created by lms_a2.sql.
// `role_id`, `status`, `failed_logins` and the two_factor_* columns are intentionally NOT fillable,
// so nobody can make themselves admin through the API (role_id defaults to 3 = student in the database).
#[Fillable(['full_name', 'email', 'phone', 'password_hash'])]
#[Hidden(['password_hash', 'two_factor_secret'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    // The new `users` table has no `remember_token` column, so "remember me" is turned off.
    protected $rememberTokenName = '';

    /**
     * Laravel's auth system reads the password through this method.
     * In the new schema the column is `password_hash`, not `password`.
     */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    /** users.role_id -> roles.id (1 = admin, 2 = librarian, 3 = student) */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** students.user_id -> users.id (only student accounts have a row here) */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'two_factor_enabled' => 'boolean',
            // Stored encrypted (see DBML). The encrypted value is long: if you ever store
            // secrets longer than ~30 characters, change the column from VARCHAR(255) to TEXT.
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }
}