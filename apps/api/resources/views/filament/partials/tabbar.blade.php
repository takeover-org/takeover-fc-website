{{-- Phone bottom bar ("Home · phone" artboard). Shown below 1024 px only. --}}
@php
    use App\Filament\Pages\Home;
    use App\Filament\Resources\Articles\ArticleResource;
    use App\Filament\Resources\GalleryAlbums\GalleryAlbumResource;
    use App\Filament\Resources\Players\PlayerResource;

    $tabs = array_filter([
        ['Home', Home::getUrl(), request()->routeIs(Home::getRouteName()), '<path d="M3 11 12 4l9 7v9H3z"/><path d="M9 20v-6h6v6"/>'],
        PlayerResource::canViewAny() ? ['Football', PlayerResource::getUrl(), request()->is('admin/players*', 'admin/fixtures*', 'admin/teams*', 'admin/staff-members*'), '<circle cx="12" cy="12" r="9"/><path d="m12 7 4 3-1.5 5h-5L8 10z"/>'] : null,
        ArticleResource::canViewAny() ? ['News', ArticleResource::getUrl(), request()->is('admin/articles*'), '<path d="M4 4h16v16H4z"/><path d="M8 8h8M8 12h8M8 16h5"/>'] : null,
        GalleryAlbumResource::canViewAny() ? ['Media', GalleryAlbumResource::getUrl(), request()->is('admin/gallery-albums*', 'admin/videos*'), '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="m21 16-5-5-8 8"/>'] : null,
    ]);
@endphp
<nav class="tfc-tabbar" aria-label="Main">
    @foreach ($tabs as [$label, $url, $active, $icon])
        <a href="{{ $url }}" @if ($active) aria-current="page" @endif>
            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg>
            {{ $label }}
        </a>
    @endforeach
    <button type="button" x-data x-on:click="$store.sidebar.open()">
        <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        More
    </button>
</nav>
