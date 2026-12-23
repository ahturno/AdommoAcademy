<x-filament-panels::page>
    @if($this->downloadLinks())
        <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-bottom:1rem;">
            @foreach($this->downloadLinks() as $label => $url)
                <x-filament::button tag="a" href="{{ $url }}" icon="heroicon-o-arrow-down-tray">{{ $label }}</x-filament::button>
            @endforeach
        </div>
    @endif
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
                @if(!empty($table['ids']))<th style="text-align:left;border-bottom:1px solid #ddd;padding:.5rem;">Action</th>@endif
            </tr></thead>
            <tbody>
            @foreach($table['rows'] as $i => $row)
                <tr>
                    @foreach($row as $cell)
                        <td style="padding:.5rem;border-bottom:1px solid #eee;">{{ $cell }}</td>
                    @endforeach
                    @if(!empty($table['ids'][$i]))
                        <td style="padding:.5rem;border-bottom:1px solid #eee;">
                            <x-filament::button color="danger" size="xs" wire:click="deleteRecord({{ $table['ids'][$i] }})" wire:confirm="Delete this record?">Delete</x-filament::button>
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</x-filament-panels::page>
