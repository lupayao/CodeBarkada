<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One finished lesson on the learning path. The unlock rules are in CodeBarkadaService.
 */
#[Fillable(['user_id', 'lesson', 'completed_at'])]
class LessonProgress extends Model
{
    // The table name is not the plural "lesson_progresses".
    protected $table = 'lesson_progress';

    // Only completed_at is stored, not created_at / updated_at.
    public $timestamps = false;

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    /** The member who finished the lesson. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
