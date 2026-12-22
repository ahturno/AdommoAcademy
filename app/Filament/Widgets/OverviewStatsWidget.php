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
    protected ?string $heading = 'আজকের সারসংক্ষেপ';
    protected function getStats(): array
    {
        $todayPayments = FeePayment::withoutGlobalScopes()->whereDate('created_at',today())->sum('amount');
        $monthPayments = FeePayment::withoutGlobalScopes()->whereMonth('created_at',now()->month)->whereYear('created_at',now()->year)->sum('amount');
        $due = FeeInvoice::withoutGlobalScopes()->sum('due_amount');
        $presentToday = AttendanceRecord::withoutGlobalScopes()->whereHas('session',fn($q)=>$q->whereDate('attendance_date',today()))->whereIn('status',['present','late'])->count();
        $sms = SmsWallet::withoutGlobalScopes()->sum('balance_credits');
        return [
            Stat::make('মোট শিক্ষার্থী', number_format(Student::withoutGlobalScopes()->where('status','active')->count()))->description('সক্রিয় শিক্ষার্থী')->color('primary'),
            Stat::make('আজকের ফি সংগ্রহ','৳'.number_format($todayPayments))->description('এই মাসে ৳'.number_format($monthPayments))->color('success'),
            Stat::make('মোট বকেয়া','৳'.number_format($due))->description('সব বিল মিলিয়ে')->color('danger'),
            Stat::make('আজ উপস্থিত', number_format($presentToday))->description('SMS ব্যালেন্স: '.number_format($sms))->color('warning'),
        ];
    }
}
