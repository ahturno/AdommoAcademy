<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\BulkSmsPage;
use App\Filament\Pages\ChangePasswordPage;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\FinanceReviewWidget;
use App\Filament\Widgets\MaterialsStockWidget;
use App\Filament\Widgets\MonthlyFinanceChartWidget;
use App\Filament\Widgets\QuickActionsWidget;
use App\Filament\Widgets\YearlyFinanceWidget;
use App\Modules\Sms\Models\SmsWallet;
use Filament\Actions\Action;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use App\Filament\Widgets\OverviewStatsWidget;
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
            ->brandName('ADOMMO Academy')
            ->brandLogo(asset('images/adommo-academy-logo.png'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('images/adommo-academy-logo.png'))
            ->login()
            // Topbar user menu: Profile (built-in page) + Change Password + Logout (built-in).
            ->profile()
            ->userMenuItems([
                Action::make('change-password')
                    ->label('Change Password')
                    ->icon('heroicon-o-key')
                    ->url(fn (): string => ChangePasswordPage::getUrl()),
            ])
            // Topbar notification bell (database notifications).
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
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
            // SMS balance badge in the topbar, next to the notification bell.
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                function (): HtmlString {
                    if (! auth()->check()) {
                        return new HtmlString('');
                    }

                    try {
                        $balance = (int) SmsWallet::withoutGlobalScopes()->sum('balance_credits');
                        $low = SmsWallet::withoutGlobalScopes()
                            ->whereColumn('balance_credits', '<=', 'low_balance_threshold')
                            ->exists();
                    } catch (\Throwable) {
                        return new HtmlString('');
                    }

                    $color = $low ? '#DC4A4A' : '#0D3F73';

                    return new HtmlString(
                        '<a href="'.e(BulkSmsPage::getUrl()).'" title="SMS Balance — click to send SMS" '
                        .'style="display:inline-flex;align-items:center;gap:.35rem;margin-inline-end:.5rem;'
                        .'padding:.3rem .7rem;border-radius:9999px;font-size:.8rem;font-weight:600;'
                        .'color:#fff;background:'.$color.';white-space:nowrap">SMS: '
                        .number_format($balance).'</a>'
                    );
                },
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                QuickActionsWidget::class,
                OverviewStatsWidget::class,
                MonthlyFinanceChartWidget::class,
                FinanceReviewWidget::class,
                MaterialsStockWidget::class,
                YearlyFinanceWidget::class,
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
