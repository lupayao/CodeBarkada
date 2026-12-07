<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row for every badge a member has earned. Badges are never taken away.
     */
    public function up(): void
    {
        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Which badge, e.g. "speed-45" or "weeks-8" (see CodeBarkadaService::badgeInfo()).
            $table->string('badge', 40);
            $table->timestamp('earned_at');

            // The same badge can only be earned once.
            $table->unique(['user_id', 'badge']);
        });
    }

    /**
     * Undo the change above (used by "php artisan migrate:rollback").
     */
    public function down(): void
    {
        Schema::dropIfExists('user_badges');
    }
};
