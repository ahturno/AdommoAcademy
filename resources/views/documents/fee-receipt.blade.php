<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:13px;color:#222}
h2{text-align:center;color:#0D3F73;margin:0 0 16px}
table{width:100%;border-collapse:collapse}td{padding:8px 6px;border-bottom:1px solid #ddd}
td.f{width:38%;font-weight:bold;color:#0D3F73}
.amount{font-size:20px;font-weight:bold;color:#0EA968}
.sign{margin-top:52px;text-align:right}
</style></head><body>
@include('documents._header')
<h2>Fee Receipt</h2>
<table>
<tr><td class="f">Receipt No.</td><td>{{ $payment->receipt_number }}</td></tr>
<tr><td class="f">Date</td><td>{{ optional($payment->paid_on)->format('d/m/Y') }}</td></tr>
<tr><td class="f">Student</td><td>{{ $payment->student?->name_en }} ({{ $payment->student?->student_code }})</td></tr>
@if($payment->branch)<tr><td class="f">Branch</td><td>{{ $payment->branch->name }}</td></tr>@endif
<tr><td class="f">Amount Received</td><td class="amount">Tk {{ number_format((float) $payment->amount, 2) }}</td></tr>
<tr><td class="f">Method</td><td>{{ $payment->method?->label() ?? $payment->method }}</td></tr>
@if($payment->transaction_reference)<tr><td class="f">TrxID / Reference</td><td>{{ $payment->transaction_reference }}</td></tr>@endif
<tr><td class="f">Remaining Due</td><td>Tk {{ number_format($dueAfter, 2) }}</td></tr>
@if($payment->status?->value === 'cancelled')<tr><td class="f">Status</td><td style="color:#DC4A4A;font-weight:bold">CANCELLED</td></tr>@endif
</table>
<div class="sign">______________________<br>Received By</div>
<p style="text-align:center;color:#777;margin-top:36px">Thank you.</p>
</body></html>
