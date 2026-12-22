<?php
namespace App\Filament\Widgets;
use App\Modules\Admission\Models\Student;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Fee\Models\FeePayment;
use App\Modules\Sms\Models\SmsWallet;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
class OverviewStatsWidget extends StatsOverviewWidget
{
    protected ?string $heading = 'Summary for Today';
    protected function getStats(): array
    {
        $todayPayments = FeePayment::withoutGlobalScopes()->whereDate('created_at',today())->sum('amount');
        $monthPayments = FeePayment::withoutGlobalScopes()->whereMonth('created_at',now()->month)->whereYear('created_at',now()->year)->sum('amount');
        $due = FeeInvoice::withoutGlobalScopes()->sum('due_amount');
        $presentToday = AttendanceRecord::withoutGlobalScopes()->whereHas('session',fn($q)=>$q->whereDate('attendance_date',today()))->whereIn('status',['present','late'])->count();
        $sms = SmsWallet::withoutGlobalScopes()->sum('balance_credits');
        return [
            Stat::make('Total Students', number_format(Student::withoutGlobalScopes()->where('status','active')->count()))->description('Active Students')->color('primary'),
            Stat::make('Fee Collected Today','Tk '.number_format($todayPayments))->description('This month: Tk '.number_format($monthPayments))->color('success'),
            Stat::make('Total Due','Tk '.number_format($due))->description('Across all invoices')->color('danger'),
            Stat::make('Present Today', number_format($presentToday))->description('SMS Balance: '.number_format($sms))->color('warning'),
        ];
    }
}
