<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * One-way upgrades from the shapes the first build stored to what the panel
 * edits now. Every method is idempotent: it only fills what is still empty and
 * only rewrites paths that still point at the old location.
 */
class LegacyContent
{
    /** table => [old paragraph column, new HTML column] */
    public const RICH_TEXT = [
        'articles' => ['body', 'body_html'],
        'players' => ['bio', 'bio_html'],
        'teams' => ['description', 'description_html'],
        'fixtures' => ['report', 'report_html'],
        'staff_members' => ['bio', 'bio_html'],
    ];

    /** table => [single-image columns], [JSON list-of-image columns] */
    public const IMAGES = [
        'players' => [['photo'], ['gallery']],
        'staff_members' => [['photo'], []],
        'teams' => [['image'], []],
        'articles' => [['featured_image'], []],
        'fixtures' => [[], ['photos']],
        'gallery_albums' => [['cover'], []],
        'gallery_photos' => [['src'], []],
        'videos' => [['thumbnail'], []],
        'partners' => [['logo'], []],
    ];

    /** Seed photography that ships with the backend, copied to the public disk. */
    public const SEED_DIR = 'seed';

    public static function upgradeRichText(): void
    {
        foreach (self::RICH_TEXT as $table => [$old, $new]) {
            if (! Schema::hasColumn($table, $new)) {
                continue;
            }

            DB::table($table)->whereNull($new)->select(['id', $old])->orderBy('id')
                ->each(function ($row) use ($table, $old, $new) {
                    $value = $row->{$old};
                    $decoded = is_string($value) ? json_decode($value, true) : null;

                    DB::table($table)->where('id', $row->id)->update([
                        $new => RichText::fromParagraphs(is_array($decoded) ? $decoded : $value),
                    ]);
                });
        }
    }

    /**
     * Copies database/seeders/media into storage and rewrites "/images/x.jpg"
     * (served by the website) to "seed/x.jpg" (served by the backend), so the
     * panel's upload fields can show, keep and replace every existing image.
     *
     * @return int number of values rewritten
     */
    public static function importSeedMedia(): int
    {
        $disk = Storage::disk('public');

        foreach (glob(database_path('seeders/media/*')) ?: [] as $file) {
            $target = self::SEED_DIR.'/'.basename($file);
            if (! $disk->exists($target)) {
                $disk->put($target, file_get_contents($file));
            }
        }

        $rewrite = function (?string $path) use ($disk): ?string {
            if ($path === null || ! str_starts_with($path, '/images/')) {
                return $path;
            }
            $target = self::SEED_DIR.'/'.basename($path);

            return $disk->exists($target) ? $target : $path;
        };

        $changed = 0;

        foreach (self::IMAGES as $table => [$singles, $lists]) {
            DB::table($table)->orderBy('id')->each(function ($row) use ($table, $singles, $lists, $rewrite, &$changed) {
                $update = [];

                foreach ($singles as $col) {
                    $new = $rewrite($row->{$col});
                    if ($new !== $row->{$col}) {
                        $update[$col] = $new;
                    }
                }

                foreach ($lists as $col) {
                    $items = json_decode((string) $row->{$col}, true);
                    if (! is_array($items)) {
                        continue;
                    }
                    $new = array_map($rewrite, $items);
                    if ($new !== $items) {
                        $update[$col] = json_encode(array_values($new));
                    }
                }

                if ($update !== []) {
                    DB::table($table)->where('id', $row->id)->update($update);
                    $changed += count($update);
                }
            });
        }

        return $changed;
    }
}
