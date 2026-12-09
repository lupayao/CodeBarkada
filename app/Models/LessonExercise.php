<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member's progress on one fill-in-the-blank exercise in a lesson.
 * The checking rules ("Show answer" after 2 wrong checks, what counts as solved) are in CodeBarkadaService.
 */
#[Fillable([
    'user_id', 'lesson', 'exercise',
    'answers', 'marks', 'last', 'wrong',
    'started_at', 'shown_at', 'solved_at', 'solo_at',
])]
class LessonExercise extends Model
{
    protected function casts(): array
    {
        return [
            'exercise' => 'integer',
            'answers' => 'array',
            'marks' => 'array',
            'wrong' => 'integer',
            'started_at' => 'datetime',
            'shown_at' => 'datetime',
            'solved_at' => 'datetime',
            'solo_at' => 'datetime',
        ];
    }

    /** The member working on this exercise. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Solved, but only after "Show answer" (not yet solved again on their own). */
    public function withHelp(): bool
    {
        return $this->solved_at !== null && $this->solo_at === null;
    }
}
