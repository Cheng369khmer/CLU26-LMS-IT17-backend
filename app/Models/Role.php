<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Matches the `roles` table in lms_a2.sql (1 = admin, 2 = librarian, 3 = student).
#[Fillable(['name'])]
class Role extends Model
{
    // The table has no created_at / updated_at columns.
    public $timestamps = false;

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}