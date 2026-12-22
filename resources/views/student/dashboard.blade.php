<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $student->name_en ?: $student->name_bn }} — Student Panel</title><style>
body{font-family:system-ui,sans-serif;background:#f1f5f9;margin:0;color:#0f172a}
header{background:#0b3c6c;color:#fff;padding:20px}.wrap{max-width:960px;margin:auto;padding:16px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px}
.card{background:#fff;border-radius:14px;padding:18px;margin:14px 0;box-shadow:0 2px 10px rgba(0,0,0,.06)}
.big{font-size:30px;font-weight:800;color:#0b3c6c}table{width:100%;border-collapse:collapse}td,th{padding:9px;border-bottom:1px solid #e2e8f0;text-align:left}
button{background:#fff;color:#0b3c6c;border:0;padding:8px 14px;border-radius:8px;font-weight:700;cursor:pointer}
</style></head><body><header><div class="wrap" style="display:flex;justify-content:space-between;align-items:center">
<div><h1 style="margin:0">{{ $student->name_en ?: $student->name_bn }}</h1><div>Code: {{ $student->student_code }}</div></div>
<form method="POST" action="{{ route('student.logout') }}">@csrf<button>Logout</button></form></div></header>
<div class="wrap">
<div class="grid">
<div class="card"><div>Attendance</div><div class="big">{{ $totalDays ? round($presentDays/$totalDays*100) : 0 }}%</div><div>{{ $presentDays }}/{{ $totalDays }} days</div></div>
<div class="card"><div>Total Due Fee</div><div class="big">Tk {{ number_format($invoices->sum('due_amount')) }}</div></div>
<div class="card"><div>Exam Results</div><div class="big">{{ $marks->count() }}</div><div>subject marks</div></div>
</div>
<div class="card"><h2>📝 Exam Results</h2><table><tr><th>Exam</th><th>Subject</th><th>Marks</th><th>Grade</th></tr>
@forelse($marks as $m)<tr><td>{{ $m->paper?->exam?->name }}</td><td>{{ $m->paper?->subject?->name ?: $m->paper?->subject?->name_bn }}</td>
<td>{{ $m->is_absent ? 'Absent' : $m->total_marks.'/'.$m->paper?->full_marks }}</td><td>{{ $m->grade }}</td></tr>
@empty<tr><td colspan="4">No results published yet.</td></tr>@endforelse</table></div>
<div class="card"><h2>💰 Fees &amp; Dues</h2><table><tr><th>Month</th><th>Total</th><th>Paid</th><th>Due</th></tr>
@forelse($invoices as $i)<tr><td>{{ $i->billing_month }}</td><td>Tk {{ number_format($i->total_amount) }}</td><td>Tk {{ number_format($i->paid_amount) }}</td><td>Tk {{ number_format($i->due_amount) }}</td></tr>
@empty<tr><td colspan="4">No fee invoices.</td></tr>@endforelse</table></div>
<div class="card"><h2>📢 Notices</h2>@forelse($notices as $n)<p><strong>{{ $n->title }}</strong><br>{{ $n->body }}</p>@empty<p>No notices.</p>@endforelse</div>
</div></body></html>
