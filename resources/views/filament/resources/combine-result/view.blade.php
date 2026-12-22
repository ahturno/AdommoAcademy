<x-filament-panels::page>
    <h3 style="font-weight:700;margin-bottom:.5rem;">{{ $this->record->name }} — Combined Merit</h3>
    @if($merit->isEmpty())
        <p>No marks found for the selected exams.</p>
    @else
        <table style="width:100%;border-collapse:collapse;">
            <thead><tr>
                <th style="text-align:left;border-bottom:1px solid #ddd;padding:.5rem;">Rank</th>
                <th style="text-align:left;border-bottom:1px solid #ddd;padding:.5rem;">Student</th>
                <th style="text-align:left;border-bottom:1px solid #ddd;padding:.5rem;">Total</th>
                <th style="text-align:left;border-bottom:1px solid #ddd;padding:.5rem;">Full Marks</th>
                <th style="text-align:left;border-bottom:1px solid #ddd;padding:.5rem;">Percent</th>
            </tr></thead>
            <tbody>
            @foreach($merit as $row)
                <tr>
                    <td style="padding:.5rem;border-bottom:1px solid #eee;">{{ $row['rank'] }}</td>
                    <td style="padding:.5rem;border-bottom:1px solid #eee;">{{ $row['student']?->name_en }}</td>
                    <td style="padding:.5rem;border-bottom:1px solid #eee;">{{ $row['total'] }}</td>
                    <td style="padding:.5rem;border-bottom:1px solid #eee;">{{ $row['full'] }}</td>
                    <td style="padding:.5rem;border-bottom:1px solid #eee;">{{ $row['percent'] }}%</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</x-filament-panels::page>
