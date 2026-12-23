<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#222}table{width:100%;border-collapse:collapse;margin:8px 0 18px}
th{background:#0D3F73;color:#fff;text-align:left;padding:6px}td{border-bottom:1px solid #ddd;padding:5px}
.r{text-align:right}.total{font-weight:bold;background:#eef6f1}h2{color:#0D3F73;font-size:16px;margin:16px 0 4px}
</style></head><body>
@include('documents._header')
<h2 style="text-align:center">Accountant Full Report</h2>
<p style="text-align:center">Period: {{ $from }} to {{ $to }}</p>
<table>
<tr><th>Summary</th><th class="r">Amount (Tk)</th></tr>
@foreach($summary as $label=>$value)<tr><td>{{ $label }}</td><td class="r">{{ number_format($value,2) }}</td></tr>@endforeach
</table>
<h2>Fee Collection</h2>
<table><tr><th>Date</th><th>Receipt</th><th>Student</th><th>Method</th><th class="r">Amount</th></tr>
@foreach($payments as $p)<tr><td>{{ $p->paid_on }}</td><td>{{ $p->receipt_number }}</td><td>{{ $p->student?->name_en }}</td><td>{{ $p->method?->label() ?? $p->method }}</td><td class="r">{{ number_format($p->amount,2) }}</td></tr>@endforeach
<tr class="total"><td colspan="4">Total Fee Collected</td><td class="r">{{ number_format($payments->sum('amount'),2) }}</td></tr></table>
<h2>Income</h2>
<table><tr><th>Date</th><th>Category</th><th>Source</th><th>Method</th><th class="r">Amount</th></tr>
@foreach($incomes as $r)<tr><td>{{ $r->record_date }}</td><td>{{ $r->category?->name }}</td><td>{{ $r->paid_to_source }}</td><td>{{ $r->method }}</td><td class="r">{{ number_format($r->amount,2) }}</td></tr>@endforeach
<tr class="total"><td colspan="4">Total Income</td><td class="r">{{ number_format($incomes->sum('amount'),2) }}</td></tr></table>
<h2>Expense</h2>
<table><tr><th>Date</th><th>Category</th><th>Paid To</th><th>Method</th><th class="r">Amount</th></tr>
@foreach($expenses as $r)<tr><td>{{ $r->record_date }}</td><td>{{ $r->category?->name }}</td><td>{{ $r->paid_to_source }}</td><td>{{ $r->method }}</td><td class="r">{{ number_format($r->amount,2) }}</td></tr>@endforeach
<tr class="total"><td colspan="4">Total Expense</td><td class="r">{{ number_format($expenses->sum('amount'),2) }}</td></tr></table>
<h2>Salary Paid</h2>
<table><tr><th>Date</th><th>Method</th><th>Reference</th><th class="r">Amount</th></tr>
@foreach($salaries as $s)<tr><td>{{ $s->paid_on }}</td><td>{{ $s->method }}</td><td>{{ $s->reference }}</td><td class="r">{{ number_format($s->amount,2) }}</td></tr>@endforeach
<tr class="total"><td colspan="3">Total Salary Paid</td><td class="r">{{ number_format($salaries->sum('amount'),2) }}</td></tr></table>
<p>Generated: {{ now()->format('d/m/Y h:i A') }}</p>
</body></html>
