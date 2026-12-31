<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Http\Middleware\RedirigirCuentaPendiente;
use App\Support\AvatarDeIniciales;
use Filament\Actions\Action;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->defaultAvatarProvider(AvatarDeIniciales::class)
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login(Login::class)
            ->registration()
            ->userMenuItems([
                Action::make('cambiarContrasena')
                    ->label('Cambiar la contraseña')
                    ->icon('heroicon-o-key')
                    ->url(fn (): string => route('security.edit')),
            ])
            ->brandName('DEVIOZ')
            ->brandLogo(asset('images/logo-devioz-light.webp'))
            ->darkModeBrandLogo(asset('images/logo-devioz.webp'))
            ->favicon(asset('images/favicon.png'))
            ->darkMode(true)
            ->unsavedChangesAlerts()
            ->sidebarCollapsibleOnDesktop()
            // «mod» es Ctrl, o Cmd en un Mac.
            ->globalSearchKeyBindings(['mod+k'])
            ->globalSearchFieldKeyBindingSuffix()
            // Las mismas letras que la portada, servidas desde aquí.
            ->font('Instrument Sans', provider: LocalFontProvider::class)
            ->renderHook(PanelsRenderHook::HEAD_START, fn (): string => Blade::render('@fonts'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => view('partials.sesion-caducada')->render())
            ->registerErrorNotification('No tienes permiso para hacer esto', 'Puede que haya cambiado el equipo del proyecto. Recarga la página.', 403)
            ->registerErrorNotification('Esto ya no existe', 'Puede que alguien lo haya borrado. Recarga la página.', 404)
            ->colors([
                // La claridad de los grises de Filament, con el tono del logo.
                'gray' => [
                    50 => 'oklch(0.985 0.003 197)',
                    100 => 'oklch(0.967 0.005 197)',
                    200 => 'oklch(0.92 0.008 197)',
                    300 => 'oklch(0.871 0.011 197)',
                    400 => 'oklch(0.705 0.016 197)',
                    500 => 'oklch(0.552 0.018 197)',
                    600 => 'oklch(0.442 0.018 197)',
                    700 => 'oklch(0.37 0.018 197)',
                    800 => 'oklch(0.274 0.018 197)',
                    900 => 'oklch(0.21 0.018 197)',
                    950 => 'oklch(0.141 0.014 197)',
                ],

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
