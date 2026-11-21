<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * កំណត់ Column ដែលអនុញ្ញាតឱ្យបញ្ចូលទិន្នន័យ (Mass Assignment Protection)
     */
    protected $fillable = [
        'role_id',
        'full_name',
        'email',
        'phone',
        'password_hash',
        'status',
        'failed_logins',
        'last_login_at',
    ];

    /**
     * លាក់ទិន្នន័យសម្ងាត់ កុំឱ្យបង្ហាញពេល Return JSON ទៅ Frontend
     */
    protected $hidden = [
        'password_hash',
        'two_factor_secret',
    ];

    /**
     * ប្រាប់ Laravel Auth ឱ្យប្រើ Column 'password_hash' ជំនួសឱ្យ 'password'
     */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }
}