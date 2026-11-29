<?php

namespace App\Providers\Filament;

use App\Filament\Support\LocalAvatarProvider;
use App\Http\Middleware\UseEnglish;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('Zirak Admin')
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->navigationGroups(['Teaching', 'Sales', 'People', 'Site'])
            // Same font as the site, served from public/build (no Google/Bunny fonts download; reads Dari and Pashto well).
            ->font('Vazirmatn Variable', url: fn () => Vite::asset('resources/css/teach-font.css'), provider: LocalFontProvider::class)
            ->favicon('/icons/icon-192.png')
            // Lesson video uploads (tus → Bunny Stream). Only the panels load this script.
            ->renderHook(PanelsRenderHook::BODY_END, fn () => Blade::render("@vite('resources/js/video-upload.js')"))
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            ->spa() // move between pages without reloading the whole panel
            ->colors(['primary' => Color::hex('#4B2A99')])
            ->viteTheme('resources/css/filament/zirak/theme.css')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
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
            ->middleware([UseEnglish::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
