<x-filament-panels::page>
    <div class="no-print" style="margin-bottom:1rem;">
        <x-filament::button onclick="window.print()">Print ID Cards</x-filament::button>
    </div>
    @if($cards->isEmpty())
        <p>No active students found.</p>
    @endif
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1rem;">
        @foreach($cards as $card)
            <div style="border:2px solid #0B3C6C;border-radius:12px;padding:1rem;page-break-inside:avoid;">
                <div style="font-weight:700;font-size:1.1rem;">{{ $card['name'] }}</div>
                <div>Student Code: {{ $card['code'] }}</div>
                <div>Class: {{ $card['class'] ?? '-' }}</div>
                <div>Batch: {{ $card['batch'] ?? '-' }}</div>
                <div>Guardian Phone: {{ $card['guardian_phone'] ?? '-' }}</div>
                <div style="margin-top:.75rem;border:1px dashed #999;border-radius:8px;padding:.5rem;text-align:center;font-family:monospace;">
                    {{ $card['qr'] }}
                </div>
            </div>
        @endforeach
    </div>
    <style>@media print { .no-print { display:none; } }</style>
</x-filament-panels::page>
