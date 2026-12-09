<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row for each fill-in-the-blank exercise a member has worked on (Step 13d).
     * Before this, progress was kept in the session, so signing out cleared it.
     */
    public function up(): void
    {
        Schema::create('lesson_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Which lesson ("1-2") and which exercise in it (1, 2, …).
            $table->string('lesson', 20);
            $table->unsignedTinyInteger('exercise');

            // The last check: what the member typed and which boxes were right (one per blank).
            $table->json('answers')->nullable();
            $table->json('marks')->nullable();
            // What happened last: 'right', 'wrong', 'empty' or 'shown'.
            $table->string('last', 10)->nullable();
            // Checks with a wrong box in this try ("Show answer" appears after 2).
            $table->unsignedSmallInteger('wrong')->default(0);

            // When this try started (the first visit, or "Try again on your own").
            $table->timestamp('started_at')->nullable();
            // The last time "Show answer" was pressed.
            $table->timestamp('shown_at')->nullable();
            // The first time every box was right, with or without help.
            $table->timestamp('solved_at')->nullable();
            // The first time it was solved without seeing the answer in that try.
            $table->timestamp('solo_at')->nullable();

            $table->timestamps();

            // One row per member per exercise.
            $table->unique(['user_id', 'lesson', 'exercise']);
        });
    }

    /**
     * Undo the change above (used by "php artisan migrate:rollback").
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_exercises');
    }
};
