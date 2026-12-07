<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One badge a member has earned. Names and rules are in CodeBarkadaService (badgeInfo).
 */
#[Fillable(['user_id', 'badge', 'earned_at'])]
class UserBadge extends Model
{
    /** This table only has "earned_at", not created_at/updated_at. */
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'earned_at' => 'datetime',
        ];
    }

    /** The member who earned it. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
