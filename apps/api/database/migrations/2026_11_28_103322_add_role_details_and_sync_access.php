<?php

use App\Support\Access;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Roles get a plain-language description and a lock (the Administrator role
 * cannot be restricted). Then the permission registry is synced and every
 * existing user is given the role their legacy users.role column named; that
 * column is kept, unread, until a later clean-up.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('description', 255)->nullable()->after('name');
            $table->boolean('is_locked')->default(false)->after('description');
        });

        Access::sync();
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn(['description', 'is_locked']);
        });
    }
};
