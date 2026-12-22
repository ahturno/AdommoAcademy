<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use App\Filament\Widgets\OverviewStatsWidget;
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
            ->brandName('ADOMMO ERP')
            ->login()
            ->colors([
                'primary' => Color::hex('#0D3F73'),
                'success' => Color::hex('#0EA968'),
                'info' => Color::hex('#1D7FC4'),
                'warning' => Color::hex('#E8A13A'),
                'danger' => Color::hex('#DC4A4A'),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            ->font('Inter')
            ->navigationGroups([
                NavigationGroup::make('Accountant'),
                NavigationGroup::make('Academic Function'),
                NavigationGroup::make('Branch Management'),
                NavigationGroup::make('Admission Management'),
                NavigationGroup::make('Student Details'),
                NavigationGroup::make('Student Attendance'),
                NavigationGroup::make('Result Management'),
                NavigationGroup::make('Class Routine'),
                NavigationGroup::make('Homework & Class Task'),
                NavigationGroup::make('Student Reports'),
                NavigationGroup::make('Teachers Management'),
                NavigationGroup::make('Employee Management'),
                NavigationGroup::make('Fee Collection'),
                NavigationGroup::make('Income'),
                NavigationGroup::make('Expense'),
                NavigationGroup::make('Materials'),
                NavigationGroup::make('Salary'),
                NavigationGroup::make('Notice'),
                NavigationGroup::make('Leads'),
                NavigationGroup::make('SMS'),
                NavigationGroup::make('ID Cards'),
                NavigationGroup::make('Roles & Permissions'),
                NavigationGroup::make('Online Course'),
                NavigationGroup::make('Subscription'),
                NavigationGroup::make('General Settings'),
                NavigationGroup::make('Help'),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString('<link rel="stylesheet" href="'.asset('css/adommo-theme.css').'">'),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                OverviewStatsWidget::class,
                AccountWidget::class,
            ])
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
