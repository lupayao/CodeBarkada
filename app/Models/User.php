<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'first_name', 'last_name', 'email', 'password',
    'role', 'grade', 'section', 'birthday', 'sex', 'address',
    'codename', 'track', 'avatar',
    'must_change_password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // The two kinds of users in the club.
    public const ROLE_ADVISER = 'adviser';

    public const ROLE_MEMBER = 'member';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'birthday' => 'date',
            'typing_lesson_seen_at' => 'datetime',
        ];
    }

    /** Is this the club adviser? */
    public function isAdviser(): bool
    {
        return $this->role === self::ROLE_ADVISER;
    }

    /** Is this a club member? */
    public function isMember(): bool
    {
        return $this->role === self::ROLE_MEMBER;
    }

    /**
     * The coder-bot color saved in "avatar" (e.g. "bot-200" gives 200).
     * Blue (200) when nothing has been picked yet.
     */
    public function avatarColor(): int
    {
        return str_starts_with((string) $this->avatar, 'bot-')
            ? (int) substr($this->avatar, 4)
            : 200;
    }

    /** All typing tests this member has finished. */
    public function typingResults(): HasMany
    {
        return $this->hasMany(TypingResult::class);
    }

    /** First and last name together, e.g. "Ana Reyes". */
    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    /** Age in whole years, worked out from the birthday (null when no birthday is saved). */
    public function age(): ?int
    {
        return $this->birthday?->age;
    }

    /** All badges this member has earned. */
    public function badges(): HasMany
    {
        return $this->hasMany(UserBadge::class);
    }

    /** Every lesson this member has finished on the learning path. */
    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /** This member's progress on every lesson exercise they have worked on. */
    public function lessonExercises(): HasMany
    {
        return $this->hasMany(LessonExercise::class);
    }

    /** This member's answers to the lessons' Check yourself questions. */
    public function lessonQuizAnswers(): HasMany
    {
        return $this->hasMany(LessonQuizAnswer::class);
    }

    /** The name to show on pages: the codename if chosen, otherwise the real name. */
    public function displayName(): string
    {
        return $this->codename ?: $this->fullName();
    }
}
