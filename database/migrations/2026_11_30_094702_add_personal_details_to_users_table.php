<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Split "name" into first and last name, and add the personal details.
     * Age is NOT stored: it is worked out from the birthday (User::age()).
     */
    public function up(): void
    {
        // 1. Add the new columns (empty for now).
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 50)->nullable()->after('id');
            $table->string('last_name', 50)->nullable()->after('first_name');
            $table->date('birthday')->nullable()->after('section');
            $table->string('sex', 10)->nullable()->after('birthday');   // "male" or "female"
            $table->string('address')->nullable()->after('sex');
        });

        // 2. Copy every old name across: the last word is the last name ("Ana Mae Reyes" → "Ana Mae" + "Reyes").
        DB::table('users')->orderBy('id')->each(function ($user) {
            $name = trim((string) $user->name);
            $space = strrpos($name, ' ');

            DB::table('users')->where('id', $user->id)->update([
                'first_name' => $space === false ? $name : substr($name, 0, $space),
                'last_name' => $space === false ? null : substr($name, $space + 1),
            ]);
        });

        // 3. Every user has a first name now, so make it required, and remove the old column.
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 50)->nullable(false)->change();
            $table->dropColumn('name');
        });
    }

    /**
     * Undo the changes above (used by "php artisan migrate:rollback").
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->default('')->after('id');
        });

        DB::table('users')->orderBy('id')->each(function ($user) {
            DB::table('users')->where('id', $user->id)->update([
                'name' => trim($user->first_name.' '.$user->last_name),
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'last_name', 'birthday', 'sex', 'address']);
        });
    }
};
