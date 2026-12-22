<x-filament-panels::page>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;">
        @foreach([
            'Total Fee Collected' => $kpis['fee_collected'],
            'Total Fee Due' => $kpis['fee_due'],
            'Total Income' => $kpis['income'],
            'Total Expense' => $kpis['expense'],
            'Salary Paid' => $kpis['salary_paid'],
            'Advance Salary Paid' => $kpis['advance_paid'],
        ] as $label => $value)
            <div style="border:1px solid #ddd;border-radius:12px;padding:1rem;">
                <div style="color:#666;">{{ $label }}</div>
                <div style="font-weight:700;font-size:1.4rem;">BDT {{ number_format($value, 2) }}</div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
