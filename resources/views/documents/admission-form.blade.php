<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:13px;color:#222}
h2{text-align:center;color:#0D3F73;margin:0 0 16px}
table{width:100%;border-collapse:collapse}td{padding:9px 6px;border-bottom:1px dotted #999}
td.f{width:38%;font-weight:bold;color:#0D3F73}
.sign{margin-top:44px;width:100%}.sign td{border:none;text-align:center;padding-top:28px;border-top:1px solid #666}
</style></head><body>
@include('documents._header')
<h2>Admission Form</h2>
<table>
@foreach(['Student Name (English)','Student Name (Bengali)','Class','Batch','Date of Birth','Gender','Blood Group','Student Phone','WhatsApp Number','Previous School','Present Address','Guardian Name','Guardian Relation','Guardian Phone','Monthly Fee (Tk)','Admission Date'] as $field)
<tr><td class="f">{{ $field }}</td><td>&nbsp;</td></tr>
@endforeach
</table>
<table class="sign"><tr><td>Guardian Signature</td><td>Student Signature</td><td>Office Signature</td></tr></table>
</body></html>
