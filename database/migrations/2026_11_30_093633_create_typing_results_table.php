<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row for every typing test a member finishes.
     */
    public function up(): void
    {
        Schema::create('typing_results', function (Blueprint $table) {
            $table->id();
            // Whose result this is. If the member is deleted, their results go too.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Which practice passage was typed (a key from CodeBarkadaService::typingPassages()).
            $table->string('passage', 20);
            $table->unsignedSmallInteger('wpm');               // words per minute (5 correct characters = 1 word)
            $table->unsignedTinyInteger('accuracy');           // percent, 0 to 100
            $table->unsignedSmallInteger('duration_seconds');  // how long the test took
            $table->timestamps();
        });
    }

    /**
     * Undo the change above (used by "php artisan migrate:rollback").
     */
    public function down(): void
    {
        Schema::dropIfExists('typing_results');
    }
};
