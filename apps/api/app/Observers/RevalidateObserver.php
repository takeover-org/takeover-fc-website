<?php

namespace App\Observers;

use App\Models\Article;
use App\Models\Fixture;
use App\Models\FixtureEvent;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\Partner;
use App\Models\Player;
use App\Models\Setting;
use App\Models\StaffMember;
use App\Models\Team;
use App\Models\Video;
use App\Models\WebsitePage;
use App\Support\FrontendRevalidator;
use Illuminate\Database\Eloquent\Model;

/**
 * Fires a frontend revalidation whenever published content changes.
 *
 * Attached in AppServiceProvider to every model the website reads.
 */
class RevalidateObserver
{
    /** Model class => the Next.js cache tag its pages are built with. */
    private const TAGS = [
        Player::class => 'players',
        Team::class => 'teams',
        Fixture::class => 'fixtures',
        FixtureEvent::class => 'fixtures',
        Article::class => 'articles',
        StaffMember::class => 'staff',
        Partner::class => 'partners',
        GalleryAlbum::class => 'albums',
        GalleryPhoto::class => 'albums',
        Video::class => 'videos',
        Setting::class => 'settings',
        WebsitePage::class => 'pages',
    ];

    public function saved(Model $model): void
    {
        $this->revalidate($model);
    }

    public function deleted(Model $model): void
    {
        $this->revalidate($model);
    }

    private function revalidate(Model $model): void
    {
        $tag = self::TAGS[$model::class] ?? null;

        if ($tag !== null) {
            FrontendRevalidator::tag($tag);
        }
    }

    /** @return array<int, class-string<Model>> */
    public static function observedModels(): array
    {
        return array_keys(self::TAGS);
    }
}
