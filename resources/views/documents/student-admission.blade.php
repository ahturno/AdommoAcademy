<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:13px;color:#222}
h2{text-align:center;color:#0D3F73;margin:0 0 6px}
h3{color:#0D3F73;border-bottom:2px solid #0EA968;padding-bottom:4px;margin:18px 0 8px}
table{width:100%;border-collapse:collapse}td{padding:6px;border-bottom:1px solid #ddd}
td.f{width:34%;font-weight:bold;color:#0D3F73}
.sign{margin-top:52px}
.sign table td{border:none;text-align:center}
</style></head><body>
@include('documents._header')
<h2>Admission Form</h2>
<p style="text-align:center;color:#555;margin:0">Student ID: {{ $student->student_code }}@if($student->admission_date) &nbsp;|&nbsp; Admission Date: {{ $student->admission_date->format('d/m/Y') }}@endif</p>

<h3>Student Information</h3>
<table>
<tr><td class="f">Name (English)</td><td>{{ $student->name_en }}</td></tr>
@if($student->name_bn)<tr><td class="f">Name (Bangla)</td><td>{{ $student->name_bn }}</td></tr>@endif
@if($student->father_name)<tr><td class="f">Father's Name</td><td>{{ $student->father_name }}</td></tr>@endif
@if($student->mother_name)<tr><td class="f">Mother's Name</td><td>{{ $student->mother_name }}</td></tr>@endif
@if($student->date_of_birth)<tr><td class="f">Date of Birth</td><td>{{ $student->date_of_birth->format('d/m/Y') }}</td></tr>@endif
@if($student->gender)<tr><td class="f">Gender</td><td>{{ $student->gender?->label() ?? $student->gender }}</td></tr>@endif
@if($student->religion)<tr><td class="f">Religion</td><td>{{ $student->religion }}</td></tr>@endif
@if($student->blood_group)<tr><td class="f">Blood Group</td><td>{{ $student->blood_group?->label() ?? $student->blood_group }}</td></tr>@endif
@if($student->nationality)<tr><td class="f">Nationality</td><td>{{ $student->nationality }}</td></tr>@endif
@if($student->birth_certificate_no)<tr><td class="f">Birth Certificate No.</td><td>{{ $student->birth_certificate_no }}</td></tr>@endif
@if($student->nid_number)<tr><td class="f">NID No.</td><td>{{ $student->nid_number }}</td></tr>@endif
@if($student->previous_school)<tr><td class="f">Previous School</td><td>{{ $student->previous_school }}</td></tr>@endif
</table>

<h3>Contact &amp; Address</h3>
<table>
@if($student->phone)<tr><td class="f">Student Phone</td><td>{{ $student->phone }}</td></tr>@endif
@if($student->whatsapp_phone)<tr><td class="f">WhatsApp</td><td>{{ $student->whatsapp_phone }}</td></tr>@endif
@if($student->email)<tr><td class="f">Email</td><td>{{ $student->email }}</td></tr>@endif
@if($student->present_address)<tr><td class="f">Present Address</td><td>{{ $student->present_address }}</td></tr>@endif
@if($student->permanent_address)<tr><td class="f">Permanent Address</td><td>{{ $student->permanent_address }}</td></tr>@endif
</table>

@if($student->guardians->isNotEmpty())
<h3>Guardian Information</h3>
<table>
@foreach($student->guardians as $guardian)
<tr><td class="f">{{ $guardian->name }}@if($guardian->relation) ({{ $guardian->relation }})@endif</td>
<td>{{ $guardian->phone }}@if($guardian->occupation) &nbsp;|&nbsp; {{ $guardian->occupation }}@endif</td></tr>
@endforeach
</table>
@endif

<h3>Admission Details</h3>
<table>
@if($student->branch)<tr><td class="f">Branch</td><td>{{ $student->branch->name }}</td></tr>@endif
@foreach($student->enrollments as $enrollment)
<tr><td class="f">Batch</td><td>{{ $enrollment->batch?->name }}@if($enrollment->monthly_fee_amount) &nbsp;|&nbsp; Monthly Fee: Tk {{ number_format((float) $enrollment->monthly_fee_amount, 0) }}@endif</td></tr>
@endforeach
@if($student->admission_type)<tr><td class="f">Admission Type</td><td>{{ $student->admission_type?->label() ?? $student->admission_type }}</td></tr>@endif
<tr><td class="f">Status</td><td>{{ $student->status?->label() ?? 'Active' }}</td></tr>
</table>

<div class="sign"><table><tr>
<td>______________________<br>Guardian Signature</td>
<td>______________________<br>Authorized Signature</td>
</tr></table></div>
</body></html>
