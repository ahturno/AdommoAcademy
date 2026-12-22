<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardBranchFilter;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Hr\Models\Staff;
use App\Modules\Hr\Models\Teacher;
use App\Modules\Sms\Models\SmsWallet;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Dashboard summary. Students, attendance, fees and teachers follow the
 * selected branch; staff and SMS balance have no branch, so they are
 * institute-level and labelled as such.
 */
class OverviewStatsWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Summary';

    protected function getStats(): array
    {
        $branchId = DashboardBranchFilter::branchId($this->pageFilters);
        $branchLabel = DashboardBranchFilter::label($branchId);

        $students = DashboardBranchFilter::apply(
            Student::withoutGlobalScopes()->where('status', 'active'),
            $branchId,
        )->count();

        $attendanceToday = fn (array $statuses) => AttendanceRecord::withoutGlobalScopes()
            ->whereHas('session', function ($q) use ($branchId) {
                $q->whereDate('attendance_date', today());
                DashboardBranchFilter::apply($q, $branchId);
            })
            ->whereIn('status', $statuses)
            ->count();

        $presentToday = $attendanceToday(['present', 'late']);
        $absentToday = $attendanceToday(['absent', 'leave']);

        $teachers = DashboardBranchFilter::apply(
            Teacher::withoutGlobalScopes()->where('status', 'active'),
            $branchId,
        )->count();

        // Staff records have no branch_id: institute-level count.
        $staff = Staff::withoutGlobalScopes()->where('status', 'active')->count();

        $feeToday = DashboardBranchFilter::apply(
            FeePayment::withoutGlobalScopes()->where('status', 'completed')->whereDate('paid_on', today()),
            $branchId,
        )->sum('amount');

        $feeMonth = DashboardBranchFilter::apply(
            FeePayment::withoutGlobalScopes()->where('status', 'completed')
                ->whereMonth('paid_on', now()->month)->whereYear('paid_on', now()->year),
            $branchId,
        )->sum('amount');

        $due = DashboardBranchFilter::apply(
            FeeInvoice::withoutGlobalScopes(),
            $branchId,
        )->sum('due_amount');

        // SMS wallet is institute-level (no branch_id).
        $smsBalance = (int) SmsWallet::withoutGlobalScopes()->sum('balance_credits');
        $smsLow = SmsWallet::withoutGlobalScopes()
            ->whereColumn('balance_credits', '<=', 'low_balance_threshold')
            ->exists();

        return [
            Stat::make('Total Students', number_format($students))
                ->description('Active students · '.$branchLabel)
                ->descriptionIcon('heroicon-o-academic-cap')
                ->color('primary'),
            Stat::make('Present Today', number_format($presentToday))
                ->description('Present + late · '.$branchLabel)
                ->descriptionIcon('heroicon-o-check-circle')
                ->color('success'),
            Stat::make('Absent Today', number_format($absentToday))
                ->description('Absent + leave · '.$branchLabel)
                ->descriptionIcon('heroicon-o-x-circle')
                ->color('danger'),
            Stat::make('Teachers / Staff', number_format($teachers).' / '.number_format($staff))
                ->description('Teachers: '.$branchLabel.' · Staff: all branches')
                ->descriptionIcon('heroicon-o-users')
                ->color('info'),
            Stat::make('Fee Collected Today', 'Tk '.number_format((float) $feeToday))
                ->description('This month: Tk '.number_format((float) $feeMonth))
                ->descriptionIcon('heroicon-o-banknotes')
                ->color('success'),
            Stat::make('Total Due', 'Tk '.number_format((float) $due))
                ->description('Across invoices · '.$branchLabel)
                ->descriptionIcon('heroicon-o-exclamation-circle')
                ->color('danger'),
            Stat::make('SMS Balance', number_format($smsBalance).' credits')
                ->description($smsLow ? 'Low balance — please recharge' : 'Institute SMS wallet')
                ->descriptionIcon('heroicon-o-chat-bubble-left-right')
                ->color($smsLow ? 'danger' : 'warning'),
        ];
    }
}
