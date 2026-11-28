{{-- Home · drawn in the "Home · laptop" and "Home · phone" artboards (M5). --}}
@php
    $icons = [
        'result' => '<circle cx="12" cy="12" r="9"/><path d="M12 3v4M12 17v4M3 12h4M17 12h4"/>',
        'article' => '<path d="M4 4h16v16H4z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'photo' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="m21 16-5-5-8 8"/>',
    ];
@endphp
<x-filament-panels::page class="tfc-home">
    <div class="tfc-home__head">
        <div>
            <h1 class="tfc-title">{{ $greeting }}{{ $firstName ? ', '.$firstName : '' }}</h1>
            <p class="tfc-sub">
                @if ($needs->isEmpty())
                    Nothing needs you right now · as at {{ $clock }}
                @else
                    {{ $needs->count() }} {{ str('thing')->plural($needs->count()) }} {{ $needs->count() === 1 ? 'needs' : 'need' }} you · as at {{ $clock }}
                @endif
            </p>
        </div>
        @if ($primary)
            <a href="{{ $primary[1] }}" class="tfc-btn tfc-btn--filled">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                {{ $primary[0] }}
            </a>
        @endif
    </div>

    <section aria-label="At a glance" class="tfc-card tfc-tiles" style="--tiles: {{ count($tiles) }}">
        @foreach ($tiles as $tile)
            <a href="{{ $tile['url'] }}" class="tfc-tile" @if (str_starts_with($tile['url'], 'http') && ! str_contains($tile['url'], request()->getHost())) target="_blank" rel="noopener" @endif>
                <span class="tfc-tile__label">{{ $tile['label'] }}</span>
                <span class="tfc-tile__value">
                    {{ $tile['value'] }}
                    @if (! empty($tile['live']))
                        <span class="tfc-pill tfc-pill--green">Live</span>
                    @endif
                </span>
                <span class="tfc-tile__detail">{{ $tile['detail'] }}</span>
            </a>
        @endforeach
    </section>

    <div class="tfc-home__grid">
        <section class="tfc-card" aria-labelledby="tfc-needs">
            <header class="tfc-card__head">
                <h2 id="tfc-needs">Needs you</h2>
                <span>{{ $needs->count() }} open</span>
            </header>
            @forelse ($needs as $item)
                <{{ $item['url'] ? 'a' : 'div' }} @if ($item['url']) href="{{ $item['url'] }}" @endif class="tfc-row">
                    <span class="tfc-ini" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">{!! $icons[$item['icon']] !!}</svg>
                    </span>
                    <span class="tfc-row__text">
                        <span class="tfc-row__title">{{ $item['title'] }}</span>
                        <span class="tfc-row__detail">{{ $item['detail'] }}</span>
                    </span>
                    <span class="tfc-pill tfc-pill--{{ $item['pill'][1] }}">{{ $item['pill'][0] }}</span>
                    @if ($item['url'])
                        <svg class="tfc-row__chev" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m9 6 6 6-6 6"/></svg>
                    @endif
                </{{ $item['url'] ? 'a' : 'div' }}>
            @empty
                <div class="tfc-empty">
                    <span class="tfc-empty__icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12 5 5 9-10"/></svg></span>
                    <p>All caught up. Results, drafts and missing photos appear here when they need you.</p>
                </div>
            @endforelse
        </section>

        <section class="tfc-card" aria-labelledby="tfc-recent">
            <header class="tfc-card__head"><h2 id="tfc-recent">Recent changes</h2></header>
            @forelse ($recent as $entry)
                <div class="tfc-row tfc-row--static">
                    <span class="tfc-ini" aria-hidden="true">{{ str($entry->user?->name ?? '?')->explode(' ')->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->join('') }}</span>
                    <span class="tfc-row__text">
                        <span class="tfc-row__title">{{ $entry->sentence() }}</span>
                        <span class="tfc-row__detail">{{ $entry->created_at->setTimezone('Africa/Kampala')->isToday() ? $entry->created_at->setTimezone('Africa/Kampala')->format('H:i') : $entry->created_at->setTimezone('Africa/Kampala')->format('D j M, H:i') }}</span>
                    </span>
                </div>
            @empty
                <div class="tfc-empty">
                    <span class="tfc-empty__icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                    <p>Every change made in the panel will be listed here, with who made it.</p>
                </div>
            @endforelse
        </section>
    </div>
</x-filament-panels::page>
