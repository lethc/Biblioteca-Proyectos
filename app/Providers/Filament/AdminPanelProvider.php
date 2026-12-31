<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Http\Middleware\RedirigirCuentaPendiente;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
// use Filament\Pages\Dashboard;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Js;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->assets([
                Js::make(
                    'checklist-sortable',
                    resource_path('js/filament/checklist-sortable.js'),
                ),
            ])
            ->login(Login::class)
            ->registration()
            ->brandName('DEVIOZ')
            ->brandLogo(asset('images/logo-devioz-light.png'))
            // ->brandLogo("https://xn--deepinenespaol-1nb.org/wp-content/uploads/2022/10/Logo-Racoon2.png")
            // ->darkModeBrandLogo(asset('images/logo-dark.png'))
            ->darkModeBrandLogo(asset('images/logo-devioz.png'))
            ->favicon(asset('images/favicon.png'))
            ->darkMode(true)
            ->colors([
                'primary' => [
                    50 => '#E6FAFA',
                    100 => '#C0F2F1',
                    200 => '#8DE5E3',
                    300 => '#59D6D2',
                    400 => '#2BC2BC',

                    500 => '#006B6F', // Color principal del logo

                    600 => '#005E61',
                    // 600 => '#005E61',
                    700 => '#004E4D',
                    800 => '#013F3E',
                    900 => '#012F2D',
                    950 => '#011B1A',
                ],
                // 'gray' => [
                //     50 => '#F8FAFC',
                //     100 => '#E2E8F0',
                //     200 => '#CBD5E1',
                //     300 => '#94A3B8',
                //     400 => '#64748B',
                //     500 => '#475569',
                //
                //     600 => '#334155',
                //     700 => '#223042',
                //
                //     800 => '#162334',
                //     900 => '#101B2A',
                //     950 => '#0B1420',
                // ],
                'success' => [
                    50 => '#ECFDF5',
                    100 => '#D1FAE5',
                    200 => '#A7F3D0',
                    300 => '#6EE7B7',
                    400 => '#34D399',
                    500 => '#00D084',
                    600 => '#00B16F',
                    700 => '#008F59',
                    800 => '#0F6B47',
                    900 => '#0A4F34',
                    950 => '#052C1D',
                ],

                'warning' => [
                    50 => '#FEFCE8',
                    100 => '#FEF9C3',
                    200 => '#FEF08A',
                    300 => '#FDE047',
                    400 => '#FACC15',
                    500 => '#EAB308',
                    600 => '#CA8A04',
                    700 => '#A16207',
                    800 => '#854D0E',
                    900 => '#713F12',
                    950 => '#422006',
                ],

                'danger' => [
                    50 => '#FEF2F2',
                    100 => '#FEE2E2',
                    200 => '#FECACA',
                    300 => '#FCA5A5',
                    400 => '#F87171',
                    500 => '#EF4444',
                    600 => '#DC2626',
                    700 => '#B91C1C',
                    800 => '#991B1B',
                    900 => '#7F1D1D',
                    950 => '#450A0A',
                ],

                'info' => [
                    50 => '#F0F9FF',
                    100 => '#E0F2FE',
                    200 => '#BAE6FD',
                    300 => '#7DD3FC',
                    400 => '#38BDF8',
                    500 => '#0EA5E9',
                    600 => '#0284C7',
                    700 => '#0369A1',
                    800 => '#075985',
                    900 => '#0C4A6E',
                    950 => '#082F49',
                ],
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                RedirigirCuentaPendiente::class,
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
