<?php

use App\Support\LegacyContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Long-form text moves from "array of paragraphs" to HTML written in a rich
 * editor.
 *
 * Expand only: the new *_html columns are added and back-filled, and the old
 * columns are left untouched so this can be rolled back without data loss.
 * They are dropped in a later migration once the site reads the new fields.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (LegacyContent::RICH_TEXT as $table => [$old, $new]) {
            Schema::table($table, function (Blueprint $t) use ($old, $new) {
                $t->longText($new)->nullable()->after($old);
            });
        }

        LegacyContent::upgradeRichText();
    }

    public function down(): void
    {
        foreach (LegacyContent::RICH_TEXT as $table => [, $new]) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn($new));
        }
    }
};
