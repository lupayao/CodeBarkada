<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How many wrong keys the member pressed during the test, even ones fixed with Backspace.
     * Empty when it isn't known (older tests, or JavaScript was off).
     */
    public function up(): void
    {
        Schema::table('typing_results', function (Blueprint $table) {
            $table->unsignedSmallInteger('mistakes')->nullable()->after('accuracy');
        });
    }

    /**
     * Undo the change above (used by "php artisan migrate:rollback").
     */
    public function down(): void
    {
        Schema::table('typing_results', function (Blueprint $table) {
            $table->dropColumn('mistakes');
        });
    }
};
