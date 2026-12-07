<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row for every lesson a member has finished on the learning path.
     * The lessons themselves are files in resources/lessons, not database rows.
     */
    public function up(): void
    {
        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Which lesson, e.g. "1-2" = island 1, lesson 2 (resources/lessons/1-2.php).
            $table->string('lesson', 20);
            $table->timestamp('completed_at');

            // A lesson can only be finished once.
            $table->unique(['user_id', 'lesson']);
        });
    }

    /**
     * Undo the change above (used by "php artisan migrate:rollback").
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_progress');
    }
};
