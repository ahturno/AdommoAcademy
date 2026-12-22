<?php
namespace App\Modules\Exam\Services;
use App\Enums\ExamStatus;
use App\Enums\SmsTriggerType;
use App\Models\User;
use App\Modules\Admission\Models\Student;
use App\Modules\Exam\Models\Exam;
use App\Modules\Exam\Models\ExamCategory;
use App\Modules\Exam\Models\ExamMark;
use App\Modules\Exam\Models\ExamPaper;
use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Services\SmsService;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
/** Exam/Result: নম্বর, grade, merit, ফল প্রকাশ + guardian SMS queue (log mode)। */
class ExamService {
 public function ensureCategories(Institute $institute): void {
  foreach ([['Daily Exam','daily'],['Weekly Exam','weekly'],['Monthly Exam','monthly'],['Term Exam','term'],['Model Test','model-test'],['Mega Exam','mega']] as $i=>[$name,$slug]) {
   ExamCategory::withoutGlobalScopes()->firstOrCreate(['institute_id'=>$institute->id,'slug'=>$slug],['name'=>$name,'sort_order'=>$i,'status'=>'active']);
  }
 }
 public static function gradeFor(float $percent): array {
  return match (true) {
   $percent>=80=>['A+',5.0],$percent>=70=>['A',4.0],$percent>=60=>['A-',3.5],
   $percent>=50=>['B',3.0],$percent>=40=>['C',2.0],$percent>=33=>['D',1.0],default=>['F',0.0],
  };
 }
 public function enterMark(ExamPaper $paper,Student $student,?float $mcq=null,?float $written=null,bool $absent=false,?User $by=null,?int $batchId=null): ExamMark {
  if ($paper->institute_id!==$student->institute_id) throw new DomainException('Marks cannot be entered for a student of another institute.');
  $total = $absent ? 0.0 : (float)($mcq??0)+(float)($written??0);
  if (!$absent && $total>(float)$paper->full_marks) throw new DomainException('Total marks cannot exceed full marks.');
  $percent = (float)$paper->full_marks>0 ? $total/(float)$paper->full_marks*100 : 0;
  [$grade,$point] = $absent ? ['F',0.0] : self::gradeFor($percent);
  return ExamMark::withoutGlobalScopes()->updateOrCreate(
   ['institute_id'=>$paper->institute_id,'exam_paper_id'=>$paper->id,'student_id'=>$student->id],
   ['batch_id'=>$batchId,'mcq_marks'=>$absent?null:$mcq,'written_marks'=>$absent?null:$written,
    'total_marks'=>$total,'grade'=>$grade,'grade_point'=>$point,'is_absent'=>$absent,'entered_by'=>$by?->id]);
 }
 /** Merit list: মোট নম্বর যোগ করে rank (সমান নম্বরে একই rank)। */
 public function meritList(Exam $exam): Collection {
  $rows = ExamMark::withoutGlobalScopes()->where('institute_id',$exam->institute_id)
   ->whereIn('exam_paper_id',$exam->papers()->withoutGlobalScopes()->pluck('id'))
   ->with('student')->get()->groupBy('student_id')->map(fn($marks)=>[
    'student'=>$marks->first()->student,
    'total'=>(float)$marks->sum('total_marks'),
    'full'=>(float)$exam->papers()->withoutGlobalScopes()->sum('full_marks'),
    'papers'=>$marks->count(),
   ])->sortByDesc('total')->values();
  $rank=0;$prev=null;
  return $rows->map(function($row,$i) use (&$rank,&$prev){
   if ($prev===null || $row['total']!==$prev) $rank=$i+1;
   $prev=$row['total']; $row['rank']=$rank;
   $row['percent']=$row['full']>0?round($row['total']/$row['full']*100,2):0;
   return $row;
  });
 }
 public function publishResult(Exam $exam,bool $sendSms=false): array {
  $exam->update(['status'=>ExamStatus::ResultPublished,'result_published_at'=>now()]);
  $queued=0;$warnings=[];
  if ($sendSms) {
   $institute=Institute::findOrFail($exam->institute_id);
   $sms=app(SmsService::class); $sms->ensureDefaults($institute);
   foreach ($this->meritList($exam) as $row) {
    $r=$sms->queueToStudentGuardians($institute,$row['student'],SmsTriggerType::Result,[
     'exam_name'=>$exam->name,'result'=>"মোট {$row['total']}/{$row['full']}, মেধাক্রম {$row['rank']}"]);
    $queued+=$r['queued']; $warnings=array_merge($warnings,$r['warnings']);
   }
  }
  return ['queued'=>$queued,'warnings'=>$warnings];
 }
}
