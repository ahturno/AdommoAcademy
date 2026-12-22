<x-filament-panels::page>
    <form wire:submit="submit" class="space-y-6">
        {{ $this->form }}
        <x-filament::button type="submit">{{ $this->submitLabel }}</x-filament::button>
    </form>
    @if($this->resultText)
        <div style="margin-top:1rem;padding:1rem;border:1px solid #ddd;border-radius:12px;">{{ $this->resultText }}</div>
    @endif
    @php($table = $this->tableData())
    @if($table && !empty($table['rows']))
        <table style="width:100%;border-collapse:collapse;margin-top:1.5rem;">
            <thead><tr>
                @foreach($table['headers'] as $header)
                    <th style="text-align:left;border-bottom:1px solid #ddd;padding:.5rem;">{{ $header }}</th>
                @endforeach
            </tr></thead>
            <tbody>
            @foreach($table['rows'] as $row)
                <tr>
                    @foreach($row as $cell)
                        <td style="padding:.5rem;border-bottom:1px solid #eee;">{{ $cell }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</x-filament-panels::page>
