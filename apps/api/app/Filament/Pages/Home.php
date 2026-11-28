<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\Fixtures\FixtureResource;
use App\Filament\Resources\Players\PlayerResource;
use App\Models\Activity;
use App\Models\Article;
use App\Models\Enquiry;
use App\Models\Fixture;
use App\Models\Player;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * The panel's home: what needs the signed-in person now, a few counts that
 * open their rows, and who changed what. Everything shown comes from the
 * database and is limited to the sections the person may view.
 */
class Home extends Dashboard
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Home';

    protected static ?string $title = 'Home';

    protected string $view = 'filament.pages.home';

    public function getHeading(): string
    {
        return '';
    }

    protected function getViewData(): array
    {
        $user = auth()->user();
        $now = now('Africa/Kampala');
        $can = fn (string $p) => $user?->can($p) ?? false;

        $awaitingResult = $can('fixtures.view')
            ? Fixture::with('team')->where('status', 'scheduled')->where('kickoff', '<', now())->orderBy('kickoff')->get()
            : collect();
        $next = $can('fixtures.view')
            ? Fixture::with('team')->where('status', 'scheduled')->where('kickoff', '>=', now())->orderBy('kickoff')->first()
            : null;
        $drafts = $can('articles.view') ? Article::where('is_published', false)->orderBy('updated_at')->get() : collect();
        $noPhoto = $can('players.view') ? Player::where('is_published', true)->where(fn ($q) => $q->whereNull('photo')->orWhere('photo', ''))->orderBy('name')->get() : collect();
        $published = $can('players.view') ? Player::where('is_published', true)->count() : 0;

        $needs = collect();
        if ($can('enquiries.view') && ($newEnquiries = Enquiry::where('status', 'new')->count()) > 0) {
            $oldest = Enquiry::where('status', 'new')->oldest()->first();
            $needs->push([
                'icon' => 'article', 'title' => 'Answer '.$newEnquiries.' new '.str('enquiry')->plural($newEnquiries),
                'detail' => 'Oldest from '.$oldest->name.', '.$oldest->created_at->diffForHumans(),
                'pill' => $oldest->created_at->lt(now()->subDays(2)) ? ['Waiting 2+ days', 'red'] : ['New', 'amber'],
                'url' => EnquiryResource::getUrl('index'),
            ]);
        }
        foreach ($awaitingResult as $f) {
            $needs->push([
                'icon' => 'result', 'title' => "Add the result for {$f->team?->short_name} vs {$f->opponent}",
                'detail' => 'Kicked off '.$f->kickoff->setTimezone('Africa/Kampala')->format('D j M, H:i').' · score and report still empty',
                'pill' => $f->kickoff->isToday() || $f->kickoff->isYesterday() ? ['Due today', 'amber'] : ['Overdue', 'red'],
                'url' => $can('fixtures.edit') ? FixtureResource::getUrl('edit', ['record' => $f]) : null,
            ]);
        }
        foreach ($drafts->take(3) as $a) {
            $needs->push([
                'icon' => 'article', 'title' => "Review \"{$a->title}\"",
                'detail' => 'Draft · last changed '.$a->updated_at->diffForHumans(),
                'pill' => ['Draft', 'neutral'],
                'url' => $can('articles.edit') ? ArticleResource::getUrl('edit', ['record' => $a]) : null,
            ]);
        }
        if ($noPhoto->isNotEmpty()) {
            $names = $noPhoto->take(2)->pluck('name')->join(', ');
            $more = $noPhoto->count() > 2 ? ' and '.($noPhoto->count() - 2).' more' : '';
            $needs->push([
                'icon' => 'photo', 'title' => 'Add photos to '.$noPhoto->count().' player '.str('profile')->plural($noPhoto->count()),
                'detail' => $names.$more,
                'pill' => ['This week', 'neutral'],
                'url' => PlayerResource::getUrl('index'),
            ]);
        }

        $lastSync = Cache::get('frontend.last_revalidated_at');

        $primary = match (true) {
            $awaitingResult->isNotEmpty() && $can('fixtures.edit') => ['Enter a result', FixtureResource::getUrl('edit', ['record' => $awaitingResult->first()])],
            $can('fixtures.create') => ['Add a fixture', FixtureResource::getUrl('create')],
            $can('articles.create') => ['Write an article', ArticleResource::getUrl('create')],
            default => null,
        };

        return [
            'greeting' => match (true) {
                $now->hour < 12 => 'Good morning', $now->hour < 17 => 'Good afternoon', default => 'Good evening'
            },
            'firstName' => str($user?->name)->before(' ')->toString(),
            'clock' => $now->format('H:i'),
            'needs' => $needs,
            'primary' => $primary,
            'tiles' => array_values(array_filter([
                $can('fixtures.view') ? [
                    'label' => 'Next match',
                    'value' => $next ? $next->kickoff->setTimezone('Africa/Kampala')->format('D j M') : 'None set',
                    'detail' => $next ? "{$next->team?->short_name} vs {$next->opponent} · ".$next->kickoff->setTimezone('Africa/Kampala')->format('H:i') : 'Add the next fixture',
                    'url' => $next && $can('fixtures.edit') ? FixtureResource::getUrl('edit', ['record' => $next]) : FixtureResource::getUrl('index'),
                ] : null,
                $can('articles.view') ? [
                    'label' => 'Drafts waiting',
                    'value' => $drafts->count().' '.str('article')->plural($drafts->count()),
                    'detail' => $drafts->isNotEmpty() ? 'Oldest changed '.$drafts->first()->updated_at->diffForHumans() : 'Nothing waiting',
                    'url' => ArticleResource::getUrl('index'),
                ] : null,
                $can('players.view') ? [
                    'label' => 'Players without a photo',
                    'value' => $noPhoto->count().' of '.$published,
                    'detail' => $noPhoto->isNotEmpty() ? 'Their pages show the crest instead' : 'Every profile has a portrait',
                    'url' => PlayerResource::getUrl('index'),
                ] : null,
                [
                    'label' => 'Website',
                    'value' => $lastSync ? 'Up to date' : 'Waiting',
                    'detail' => $lastSync ? 'Last change reached it at '.Carbon::parse($lastSync)->setTimezone('Africa/Kampala')->format('j M, H:i') : 'No change sent yet',
                    'live' => (bool) $lastSync,
                    'url' => 'https://fc.takeovercreatives.com',
                ],
            ])),
            'recent' => Activity::with('user')->latest('created_at')->limit(6)->get(),
        ];
    }

    /** No widgets: the view draws everything. */
    public function getWidgets(): array
    {
        return [];
    }
}
