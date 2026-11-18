<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Matches the `students` table in lms_a2.sql (one row per student user).
#[Fillable(['user_id', 'student_card_no', 'faculty', 'year_of_study'])]
class Student extends Model
{
    // The table has no created_at / updated_at columns.
    public $timestamps = false;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}