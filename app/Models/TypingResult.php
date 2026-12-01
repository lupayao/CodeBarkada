<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One finished typing test. The scores are worked out in CodeBarkadaService.
 */
#[Fillable(['user_id', 'passage', 'level', 'wpm', 'accuracy', 'mistakes', 'duration_seconds', 'target_wpm', 'target_accuracy', 'passed'])]
class TypingResult extends Model
{
    protected function casts(): array
    {
        return [
            'wpm' => 'integer',
            'accuracy' => 'integer',
            'mistakes' => 'integer',
            'duration_seconds' => 'integer',
            'level' => 'integer',
            'target_wpm' => 'integer',
            'target_accuracy' => 'integer',
            'passed' => 'boolean',
        ];
    }

    /** The member who took the test. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
