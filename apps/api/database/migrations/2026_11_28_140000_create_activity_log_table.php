<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only record of who changed what in the panel. Rows are never
 * updated or deleted by the application.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 20);               // created | updated | deleted
            $table->string('subject_type', 60);         // App\Models\Player → "Player"
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label', 190);       // what it was called at the time
            $table->json('fields')->nullable();         // names of the fields that changed
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log');
    }
};
