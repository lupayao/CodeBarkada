<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Typing levels: every test now remembers its level, the target it had to beat, and whether it passed.
     * Tests saved before levels existed get level 0 ("practice") and did not pass.
     */
    public function up(): void
    {
        Schema::table('typing_results', function (Blueprint $table) {
            $table->unsignedInteger('level')->default(0)->after('passage');
            // The target is saved with the test, so old results still show the target they had.
            $table->unsignedSmallInteger('target_wpm')->nullable()->after('duration_seconds');
            $table->unsignedTinyInteger('target_accuracy')->nullable()->after('target_wpm');
            $table->boolean('passed')->default(false)->after('target_accuracy');
        });
    }

    /**
     * Undo the change above (used by "php artisan migrate:rollback").
     */
    public function down(): void
    {
        Schema::table('typing_results', function (Blueprint $table) {
            $table->dropColumn(['level', 'target_wpm', 'target_accuracy', 'passed']);
        });
    }
};
