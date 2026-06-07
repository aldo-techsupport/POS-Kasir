<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\AdminStatsWidget;
use App\Filament\Widgets\KasirStatsWidget;
use App\Filament\Widgets\RecentSalesWidget;
use App\Filament\Widgets\SuperadminStatsWidget;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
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
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('')
            ->login()
            ->brandName('Raffi POS')
            ->darkMode(false)
            ->colors([
                'primary' => Color::Blue,
            ])
            ->navigationGroups([
                NavigationGroup::make('Manajemen Toko'),
                NavigationGroup::make('Transaksi'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                SuperadminStatsWidget::class,
                AdminStatsWidget::class,
                KasirStatsWidget::class,
                RecentSalesWidget::class,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render(<<<'HTML'
                    <style>
                        /* Sidebar tema gelap */
                        .fi-sidebar, .fi-sidebar-header, .fi-sidebar-nav {
                            background-color: #1e293b !important;
                        }
                        .fi-sidebar-header { border-bottom: 1px solid #334155 !important; }
                        .fi-sidebar-group-label { color: #64748b !important; }
                        .fi-sidebar-item-label { color: #e2e8f0 !important; }
                        .fi-sidebar-item-icon { color: #94a3b8 !important; }
                        .fi-sidebar-item-btn:hover { background-color: #334155 !important; }
                        .fi-sidebar-item-btn:hover .fi-sidebar-item-label,
                        .fi-sidebar-item-btn:hover .fi-sidebar-item-icon { color: #fff !important; }
                        /* Item aktif */
                        .fi-sidebar-item.fi-active .fi-sidebar-item-btn { background-color: #2563eb !important; }
                        .fi-sidebar-item.fi-active .fi-sidebar-item-label,
                        .fi-sidebar-item.fi-active .fi-sidebar-item-icon { color: #fff !important; }

                        /* Mode clean (halaman Kasir): sembunyikan sidebar & topbar */
                        body.pos-clean .fi-sidebar,
                        body.pos-clean .fi-topbar,
                        body.pos-clean .fi-layout-sidebar-toggle-btn-ctn { display: none !important; }
                        body.pos-clean .fi-main-ctn { padding-left: 0 !important; margin-left: 0 !important; }
                        body.pos-clean .fi-main { max-width: 100% !important; }
                        .pos-back-btn {
                            position: fixed; left: 20px; bottom: 20px; z-index: 60;
                            display: inline-flex; align-items: center; justify-content: center;
                            height: 48px; width: 48px; border-radius: 9999px;
                            background: #1e293b; color: #fff;
                            text-decoration: none; box-shadow: 0 4px 12px rgba(0,0,0,.2);
                            transition: background .15s;
                        }
                        .pos-back-btn:hover { background: #0f172a; }
                        .pos-back-btn svg { height: 22px; width: 22px; }
                    </style>
                HTML),
            )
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
