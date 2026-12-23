<x-filament-panels::page>
    <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-bottom:1rem;">
        <x-filament::button tag="a" href="{{ route('documents.accountant-report') }}" icon="heroicon-o-arrow-down-tray">Download Full Report (This Month, PDF)</x-filament::button>
        <x-filament::button tag="a" color="gray" href="{{ route('documents.accountant-report', ['from' => '2000-01-01', 'to' => now()->toDateString()]) }}" icon="heroicon-o-arrow-down-tray">Download Full Report (All Time, PDF)</x-filament::button>
        <x-filament::button tag="a" color="gray" href="{{ route('documents.payment-report-excel') }}" icon="heroicon-o-table-cells">Payment Report (Excel)</x-filament::button>
    </div>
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
