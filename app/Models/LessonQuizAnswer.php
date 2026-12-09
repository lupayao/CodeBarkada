<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member's answer to one 🧠 Check yourself question in a lesson.
 * Which choice is right is in the lesson file; the checking is in CodeBarkadaService.
 */
#[Fillable(['user_id', 'lesson', 'question', 'first_choice', 'first_right', 'last_choice'])]
class LessonQuizAnswer extends Model
{
    protected function casts(): array
    {
        return [
            'question' => 'integer',
            'first_choice' => 'integer',
            'first_right' => 'boolean',
            'last_choice' => 'integer',
        ];
    }

    /** The member who answered. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
