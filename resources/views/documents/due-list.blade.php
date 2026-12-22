<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#222}
h2{text-align:center;color:#0D3F73;margin:0 0 4px}
.sub{text-align:center;color:#555;margin-bottom:14px}
table{width:100%;border-collapse:collapse}th,td{padding:7px 6px;border:1px solid #ccc;text-align:left}
th{background:#0D3F73;color:#fff}.r{text-align:right}.total{font-weight:bold;background:#e8f6ef}
</style></head><body>
@include('documents._header')
<h2>Due List</h2>
<div class="sub">Generated: {{ now()->format('d/m/Y') }} &middot; {{ $invoices->count() }} due bill(s)</div>
<table>
<tr><th>#</th><th>Student</th><th>Invoice No.</th><th>Month</th><th class="r">Total (Tk)</th><th class="r">Paid (Tk)</th><th class="r">Due (Tk)</th><th>Due Date</th></tr>
@forelse($invoices as $i => $invoice)
<tr><td>{{ $i + 1 }}</td><td>{{ $invoice->student?->name_en }} ({{ $invoice->student?->student_code }})</td>
<td>{{ $invoice->invoice_number }}</td><td>{{ $invoice->billing_month ?? '-' }}</td>
<td class="r">{{ number_format((float) $invoice->total_amount, 2) }}</td>
<td class="r">{{ number_format((float) $invoice->paid_amount, 2) }}</td>
<td class="r">{{ number_format((float) $invoice->due_amount, 2) }}</td>
<td>{{ optional($invoice->due_date)->format('d/m/Y') }}</td></tr>
@empty
<tr><td colspan="8" style="text-align:center">No due bills. Everyone has paid.</td></tr>
@endforelse
<tr class="total"><td colspan="6" class="r">Total Due</td><td class="r">Tk {{ number_format($totalDue, 2) }}</td><td></td></tr>
</table>
</body></html>
