<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Exam\Models\ExamMark;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Platform\Models\Notice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
/** Student Panel: own result, attendance, fee/due, notices — only own records. */
class StudentPanelController extends Controller
{
    public function showLogin() { return view('student.login'); }
    public function login(Request $request)
    {
        $data = $request->validate(['identifier'=>'required|string','password'=>'required|string']);
        $user = User::where('username',$data['identifier'])->orWhere('email',$data['identifier'])->orWhere('phone',$data['identifier'])->first();
        if (!$user || !Hash::check($data['password'],$user->password) || !$user->student) {
            return back()->withErrors(['identifier'=>'Student code/email or password did not match.'])->onlyInput('identifier');
        }
        Auth::login($user); $request->session()->regenerate();
        return redirect()->route('student.dashboard');
    }
    public function logout(Request $request)
    {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('student.login');
    }
    public function dashboard(Request $request)
    {
        $student = $request->user()->student;
        abort_if(!$student,403);
        $marks = ExamMark::withoutGlobalScopes()->where('student_id',$student->id)
            ->with(['paper.exam','paper.subject'])->latest()->take(20)->get();
        $attendance = AttendanceRecord::withoutGlobalScopes()->where('student_id',$student->id);
        $totalDays = (clone $attendance)->count();
        $presentDays = (clone $attendance)->whereIn('status',['present','late'])->count();
        $invoices = FeeInvoice::withoutGlobalScopes()->where('student_id',$student->id)->latest('issue_date')->take(12)->get();
        $batchIds = $student->enrollments()->where('status','active')->pluck('batch_id');
        $notices = Notice::withoutGlobalScopes()->where('institute_id',$student->institute_id)
            ->where('status','published')->where(fn($q)=>$q->whereNull('batch_id')->orWhereIn('batch_id',$batchIds))
            ->latest('published_at')->take(10)->get();
        return view('student.dashboard',compact('student','marks','totalDays','presentDays','invoices','notices'));
    }
}
