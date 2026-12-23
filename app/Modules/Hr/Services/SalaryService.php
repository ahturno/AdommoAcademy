<?php
namespace App\Modules\Hr\Services;
use App\Enums\SalaryPaymentType;
use App\Enums\SalaryStatus;
use App\Models\User;
use App\Modules\Hr\Models\SalaryPayment;
use App\Modules\Hr\Models\SalaryRecord;
use App\Modules\Hr\Models\Teacher;
use DomainException;
use Illuminate\Support\Facades\DB;
/** Teacher salary: assignment rate থেকে মাসিক বেতন, ledger payment। */
class SalaryService {
 /** Net salary = base + bonus − deduction − advance (never below zero). */
 public static function calculateNet(float $base,float $bonus=0,float $deduction=0,float $advance=0): float {
  return max(0.0, round($base + $bonus - $deduction - $advance, 2));
 }
 public function generateMonthly(Teacher $teacher,string $month,float $bonus=0,float $deduction=0,float $advance=0): SalaryRecord {
  if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$month)) throw new DomainException('Month must be in YYYY-MM format.');
  $base=0.0;
  foreach ($teacher->assignments()->withoutGlobalScopes()->where('status','active')->with('batch')->get() as $a) {
   $base += match ($a->payment_type) {
    SalaryPaymentType::MonthlyFixed,SalaryPaymentType::PerBatch=>(float)$a->rate_amount,
    SalaryPaymentType::PerStudent=>(float)$a->rate_amount*$a->batch->activeStudentCount(),
    SalaryPaymentType::PerClass=>0.0, // ক্লাস সংখ্যা routine module এলে যোগ হবে; এখন manual base
   };
  }
  $net=self::calculateNet($base,$bonus,$deduction,$advance);
  return SalaryRecord::withoutGlobalScopes()->updateOrCreate(
   ['institute_id'=>$teacher->institute_id,'teacher_id'=>$teacher->id,'salary_month'=>$month],
   ['base_amount'=>$base,'bonus_amount'=>$bonus,'deduction_amount'=>$deduction,'advance_amount'=>$advance,
    'net_amount'=>$net,'status'=>SalaryStatus::Approved]);
 }
 public function pay(SalaryRecord $record,float $amount,string $method='cash',?string $reference=null,?User $by=null): SalaryPayment {
  if ($amount<=0) throw new DomainException('Payment amount must be positive.');
  return DB::transaction(function() use ($record,$amount,$method,$reference,$by){
   $record=SalaryRecord::withoutGlobalScopes()->lockForUpdate()->findOrFail($record->id);
   if ($amount>$record->dueAmount()+0.001) throw new DomainException('Salary payment cannot exceed the due amount.');
   $payment=SalaryPayment::create(['institute_id'=>$record->institute_id,'salary_record_id'=>$record->id,
    'amount'=>$amount,'method'=>$method,'reference'=>$reference,'paid_on'=>now()->toDateString(),'recorded_by'=>$by?->id]);
   $record->paid_amount=(float)$record->paid_amount+$amount;
   $record->status=$record->dueAmount()<=0.001?SalaryStatus::Paid:SalaryStatus::PartiallyPaid;
   $record->save();
   return $payment;
  });
 }
}
