<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Profile;
use App\Filament\Support\InitialsAvatar;
use Filament\Actions\Action;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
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
            ->brandName('Be Collection')
            ->brandLogo(asset('img/logo-noir.png'))
            ->darkModeBrandLogo(asset('img/logo-blanc.png'))
            ->brandLogoHeight('3rem')
            ->font('Alexandria', url: asset('css/fonts.css'), provider: LocalFontProvider::class)
            ->profile(Profile::class, isSimple: false)
            ->defaultAvatarProvider(InitialsAvatar::class)
            ->userMenuItems([
                Action::make('password')->label('Mot de passe')->icon(Heroicon::OutlinedKey)->url(fn () => Profile::getUrl().'#mot-de-passe'),
                Action::make('site')->label('Voir le site')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->url(fn () => url('/'), true),
            ])
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups(['Ventes', 'For You', 'Catalogue', 'Promotions', 'Magasins', 'Administration'])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => new HtmlString('<link rel="stylesheet" href="'.asset('css/admin.css').'?v='.filemtime(public_path('css/admin.css')).'">'))
            ->colors([
                'primary' => array_replace(Color::Neutral, [500 => 'oklch(0.37 0 0)', 600 => 'oklch(0 0 0)']),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
