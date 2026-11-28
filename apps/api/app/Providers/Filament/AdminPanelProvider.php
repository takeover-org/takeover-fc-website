<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Home;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The Takeover FC admin panel.
 *
 * Branded in the club's own colours so it reads as club software rather than a
 * generic dashboard, and grouped so the two things staff touch weekly —
 * football and the newsroom — sit at the top of the navigation.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            ->profile()
            ->brandName('Takeover FC')
            ->brandLogo(fn () => view('filament.partials.brand'))
            ->brandLogoHeight('32px')
            ->favicon(asset('favicon.png'))
            // M5: drawn in the "Takeover FC admin panel" design canvas.
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->font('Inter')
            ->defaultAvatarProvider(\App\Filament\InitialsAvatar::class)
            ->topNavigation()
            ->darkMode(false)
            ->maxContentWidth('full')
            ->globalSearchKeyBindings(['/', 'mod+k'])
            ->renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, fn () => view('filament.partials.auth-brand'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => auth()->check() ? view('filament.partials.tabbar') : '')
            ->colors([
                // Sampled from the club crest: emerald #083018, gold #A88838.
                'primary' => Color::hex('#083018'),
                'gray' => Color::Slate,
                'success' => Color::hex('#1DBE63'),
                'warning' => Color::hex('#C9A227'),
                'danger' => Color::Rose,
            ])
            ->navigationGroups([
                // At most five words in the bar, Home included (§3.1).
                NavigationGroup::make('Football'),
                NavigationGroup::make('News'),
                NavigationGroup::make('Media'),
                NavigationGroup::make('More'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Home::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
