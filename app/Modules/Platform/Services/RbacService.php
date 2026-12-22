<?php
namespace App\Modules\Platform\Services;
use App\Models\User;
use App\Modules\Platform\Models\Institute;
use App\Modules\Platform\Models\Permission;
use App\Modules\Platform\Models\Role;
use Illuminate\Support\Facades\DB;
/** Role/Permission (ERD Section 4): preset seed + data-driven permission. */
class RbacService {
 public const PERMISSIONS = [
  'dashboard.view'=>['dashboard','ড্যাশবোর্ড দেখা'],'admission.manage'=>['admission','ভর্তি ব্যবস্থাপনা'],
  'student.view'=>['student','শিক্ষার্থী দেখা'],'student.manage'=>['student','শিক্ষার্থী ব্যবস্থাপনা'],
  'attendance.mark'=>['attendance','হাজিরা দেওয়া'],'attendance.view'=>['attendance','হাজিরা দেখা'],
  'fee.receive'=>['fee','ফি গ্রহণ'],'fee.view'=>['fee','ফি/বকেয়া দেখা'],'fee.manage'=>['fee','ফি সেটআপ'],
  'sms.send'=>['sms','SMS পাঠানো'],'sms.wallet'=>['sms','SMS ওয়ালেট'],
  'exam.manage'=>['exam','পরীক্ষা ব্যবস্থাপনা'],'exam.marks_entry'=>['exam','নম্বর এন্ট্রি'],'exam.view'=>['exam','ফল দেখা'],
  'teacher.manage'=>['hr','শিক্ষক ব্যবস্থাপনা'],'salary.manage'=>['hr','বেতন ব্যবস্থাপনা'],
  'notice.manage'=>['notice','নোটিশ ব্যবস্থাপনা'],'settings.manage'=>['settings','সেটিংস'],
  'roles.manage'=>['settings','Role/Permission'],'reports.view'=>['reports','রিপোর্ট দেখা'],
  'student_panel.view'=>['student_panel','স্টুডেন্ট প্যানেল'],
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
   Permission::firstOrCreate(['key'=>$key],['module'=>$module,'name'=>$name]);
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
  return $role;
 }
 public function hasPermission(User $user,string $key): bool {
  return $user->roles()->whereHas('permissions',fn($q)=>$q->where('key',$key))->exists();
 }
 public function hasRole(User $user,string $slug): bool {
  return $user->roles()->where('slug',$slug)->exists();
 }
}
