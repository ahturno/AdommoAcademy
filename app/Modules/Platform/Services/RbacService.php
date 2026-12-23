<?php
namespace App\Modules\Platform\Services;
use App\Models\User;
use App\Modules\Platform\Models\ActivityLog;
use App\Modules\Platform\Models\Institute;
use App\Modules\Platform\Models\Permission;
use App\Modules\Platform\Models\Role;
use Illuminate\Support\Facades\DB;
/** Role/Permission (ERD Section 4): preset seed + data-driven permission. */
class RbacService {
 public const PERMISSIONS = [
  'dashboard.view'=>['dashboard','View Dashboard'],'admission.manage'=>['admission','Manage Admission'],
  'student.view'=>['student','View Students'],'student.manage'=>['student','Manage Students'],
  'attendance.mark'=>['attendance','Mark Attendance'],'attendance.view'=>['attendance','View Attendance'],
  'fee.receive'=>['fee','Receive Fees'],'fee.view'=>['fee','View Fees/Dues'],'fee.manage'=>['fee','Fee Setup'],
  'sms.send'=>['sms','Send SMS'],'sms.wallet'=>['sms','SMS Wallet'],
  'exam.manage'=>['exam','Manage Exams'],'exam.marks_entry'=>['exam','Enter Marks'],'exam.view'=>['exam','View Results'],
  'teacher.manage'=>['hr','Manage Teachers'],'salary.manage'=>['hr','Manage Salary'],
  'notice.manage'=>['notice','Manage Notices'],'settings.manage'=>['settings','Settings'],
  'roles.manage'=>['settings','Role/Permission'],'reports.view'=>['reports','View Reports'],
  'student_panel.view'=>['student_panel','Student Panel'],
 ];
 public const PRESETS = [
  'super-admin'=>['SaaS Super Admin','*'],
  'institute-admin'=>['Institute Admin','*'],
  'accountant'=>['Accountant',['dashboard.view','fee.receive','fee.view','fee.manage','salary.manage','reports.view','student.view']],
  'teacher'=>['Teacher',['dashboard.view','attendance.mark','attendance.view','exam.marks_entry','exam.view','student.view']],
  'staff'=>['Staff',['dashboard.view','admission.manage','student.view','attendance.view','notice.manage']],
  'student'=>['Student',['student_panel.view']],
  'branch-manager'=>['Branch Manager',['dashboard.view','admission.manage','student.view','student.manage','attendance.mark','attendance.view','fee.view','exam.view','reports.view','notice.manage']],
  'guardian'=>['Guardian',['student_panel.view']],
 ];
 public function ensurePresets(?Institute $institute=null): void {
  foreach (self::PERMISSIONS as $key=>[$module,$name]) {
   Permission::updateOrCreate(['key'=>$key],['module'=>$module,'name'=>$name]);
  }
  foreach (self::PRESETS as $slug=>[$name,$perms]) {
   $role = Role::withoutGlobalScopes()->firstOrCreate(
    ['institute_id'=>$institute?->id,'slug'=>$slug],
    ['name'=>$name,'is_system'=>true,'is_active'=>true]);
   $ids = $perms==='*' ? Permission::pluck('id')->all()
    : Permission::whereIn('key',$perms)->pluck('id')->all();
   $role->permissions()->syncWithoutDetaching($ids);
  }
 }
 public function assignRole(User $user,string $slug,?Institute $institute=null,?User $by=null): Role {
  $this->ensurePresets($institute);
  $role = Role::withoutGlobalScopes()->where('institute_id',$institute?->id)->where('slug',$slug)->firstOrFail();
  DB::table('user_roles')->updateOrInsert(
   ['institute_id'=>$institute?->id,'user_id'=>$user->id,'role_id'=>$role->id],
   ['assigned_by'=>$by?->id,'updated_at'=>now(),'created_at'=>now()]);
  ActivityLog::record($institute?->id,'Role Assigned',$role->name.' ('.$role->slug.') → '.$user->name.' ('.($user->email ?: $user->username).')');
  return $role;
 }
 public function hasPermission(User $user,string $key): bool {
  return $user->roles()->whereHas('permissions',fn($q)=>$q->where('key',$key))->exists();
 }
 public function hasRole(User $user,string $slug): bool {
  return $user->roles()->where('slug',$slug)->exists();
 }
}
