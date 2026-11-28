<?php

use App\Support\PageContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The website's own pages become editable. Each page is created with the
 * words the site shipped with (database/seeders/data/pages.json, generated
 * from apps/web/src/content), so nothing changes on the site until someone
 * edits it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('title', 120);
            $table->json('content')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        PageContent::seedMissing();
    }

    public function down(): void
    {
        Schema::dropIfExists('website_pages');
    }
};
