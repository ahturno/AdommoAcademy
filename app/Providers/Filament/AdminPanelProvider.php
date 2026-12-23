<?php

namespace App\Providers\Filament;

use Filament\Auth\MultiFactor\App\AppAuthentication;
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
use App\Support\TenantBranding;
use Filament\Actions\Action;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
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
            // Buyer branding: name/logo from Institute Profile, Academy default.
            ->brandName(fn (): string => TenantBranding::name())
            ->brandLogo(fn (): string => TenantBranding::logoUrl())
            ->brandLogoHeight('2.5rem')
            ->favicon(fn (): string => TenantBranding::logoUrl())
            ->login()
            // Optional two-step verification (authenticator app + recovery
            // codes). Not required: each user turns it on from their own
            // profile, nobody gets locked out by switching this on.
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ])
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
                'primary' => Color::hex(TenantBranding::primaryColor()),
                'success' => Color::hex('#0EA968'),
                'info' => Color::hex('#1D7FC4'),
                'warning' => Color::hex('#E8A13A'),
                'danger' => Color::hex('#DC4A4A'),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            ->font('Inter')
            ->navigationGroups([
                NavigationGroup::make('Quick Actions'),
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
            // Quick Actions in the sidebar too (same shortcuts as the dashboard widget).
            ->navigationItems([
                NavigationItem::make('New Admission')->group('Quick Actions')->sort(1)
                    ->icon('heroicon-o-user-plus')
                    ->url(fn (): string => \App\Filament\Pages\NewAdmissionPage::getUrl()),
                NavigationItem::make('Receive Money')->group('Quick Actions')->sort(2)
                    ->icon('heroicon-o-banknotes')
                    ->url(fn (): string => \App\Filament\Pages\ReceiveMoneyPage::getUrl()),
                NavigationItem::make('Mark Attendance')->group('Quick Actions')->sort(3)
                    ->icon('heroicon-o-check-badge')
                    ->url(fn (): string => \App\Filament\Pages\MarkAttendancePage::getUrl()),
                NavigationItem::make('Add Expense')->group('Quick Actions')->sort(4)
                    ->icon('heroicon-o-arrow-trending-down')
                    ->url(fn (): string => \App\Filament\Resources\ExpenseRecordResource::getUrl('create')),
                NavigationItem::make('Add Income')->group('Quick Actions')->sort(5)
                    ->icon('heroicon-o-arrow-trending-up')
                    ->url(fn (): string => \App\Filament\Resources\IncomeRecordResource::getUrl('create')),
                NavigationItem::make('Send SMS')->group('Quick Actions')->sort(6)
                    ->icon('heroicon-o-paper-airplane')
                    ->url(fn (): string => \App\Filament\Pages\BulkSmsPage::getUrl()),
                NavigationItem::make('Create Batch')->group('Quick Actions')->sort(7)
                    ->icon('heroicon-o-users')
                    ->url(fn (): string => \App\Filament\Resources\BatchResource::getUrl('create')),
                NavigationItem::make('Student List')->group('Quick Actions')->sort(8)
                    ->icon('heroicon-o-academic-cap')
                    ->url(fn (): string => \App\Filament\Resources\StudentResource::getUrl('index')),
                NavigationItem::make('Add Notice')->group('Quick Actions')->sort(9)
                    ->icon('heroicon-o-megaphone')
                    ->url(fn (): string => \App\Filament\Resources\NoticeResource::getUrl('create')),
            ])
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
