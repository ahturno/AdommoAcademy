<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#222}table{width:100%;border-collapse:collapse;margin:8px 0}
th{background:#0D3F73;color:#fff;text-align:left;padding:6px}td{border-bottom:1px solid #ddd;padding:5px}
.r{text-align:right}.total{font-weight:bold;background:#eef6f1}
</style></head><body>
@include('documents._header')
<h2 style="text-align:center;color:#0D3F73">Payment Report</h2>
<p style="text-align:center">Period: {{ $from }} to {{ $to }}@if($studentName) — Student: {{ $studentName }}@endif</p>
<table><tr><th>Date</th><th>Receipt</th><th>Student</th><th>Code</th><th>Method</th><th>Status</th><th class="r">Amount (Tk)</th></tr>
@foreach($payments as $p)<tr><td>{{ $p->paid_on }}</td><td>{{ $p->receipt_number }}</td><td>{{ $p->student?->name_en }}</td><td>{{ $p->student?->student_code }}</td><td>{{ $p->method?->label() ?? $p->method }}</td><td>{{ $p->status?->label() ?? $p->status }}</td><td class="r">{{ number_format($p->amount,2) }}</td></tr>@endforeach
<tr class="total"><td colspan="6">Total Collected (completed)</td><td class="r">{{ number_format($total,2) }}</td></tr>
<tr class="total"><td colspan="6">Total Due</td><td class="r">{{ number_format($totalDue,2) }}</td></tr></table>
<p>Generated: {{ now()->format('d/m/Y h:i A') }}</p>
</body></html>
