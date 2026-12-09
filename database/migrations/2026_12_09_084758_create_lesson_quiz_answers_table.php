<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row for each 🧠 Check yourself question a member has answered (Step 13d-3).
     * The first answer is kept for the skill profile (Step 15); a wrong answer can be tried again.
     */
    public function up(): void
    {
        Schema::create('lesson_quiz_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Which lesson ("1-2") and which question in it (1, 2, …).
            $table->string('lesson', 20);
            $table->unsignedTinyInteger('question');

            // The first answer (choice 0 = A) and whether it was right. These never change.
            $table->unsignedTinyInteger('first_choice');
            $table->boolean('first_right');
            // The latest answer, after trying again.
            $table->unsignedTinyInteger('last_choice');

            // created_at = when the first answer was given, updated_at = the latest one.
            $table->timestamps();

            // One row per member per question.
            $table->unique(['user_id', 'lesson', 'question']);
        });
    }

    /**
     * Undo the change above (used by "php artisan migrate:rollback").
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_quiz_answers');
    }
};
