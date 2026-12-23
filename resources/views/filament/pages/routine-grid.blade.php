<x-filament-panels::page>
    <form class="space-y-6">
        {{ $this->form }}
    </form>

    @php($grid = $this->grid())

    @if ($grid === null)
        <p style="margin-top:1rem;color:#6b7280;">Select a batch above to see its weekly routine grid.</p>
    @elseif (empty($grid['slots']))
        <p style="margin-top:1rem;color:#6b7280;">
            No active routine entries for {{ $grid['batchName'] }} yet.
            Add them from Class Routine &rarr; View Class Routine.
        </p>
    @else
        <h2 style="margin-top:1.5rem;font-size:1.1rem;font-weight:600;">
            Weekly Routine — {{ $grid['batchName'] }}
        </h2>
        <div style="overflow-x:auto;margin-top:.75rem;">
            <table style="width:100%;border-collapse:collapse;min-width:640px;">
                <thead>
                    <tr>
                        <th style="text-align:left;border:1px solid #e5e7eb;padding:.5rem;background:#f9fafb;">Day</th>
                        @foreach ($grid['slots'] as $slot)
                            <th style="text-align:left;border:1px solid #e5e7eb;padding:.5rem;background:#f9fafb;white-space:nowrap;">
                                {{ $slot }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($grid['days'] as $dayKey => $dayLabel)
                        <tr>
                            <td style="border:1px solid #e5e7eb;padding:.5rem;font-weight:600;white-space:nowrap;">
                                {{ $dayLabel }}
                            </td>
                            @foreach ($grid['slots'] as $slot)
                                <td style="border:1px solid #e5e7eb;padding:.5rem;vertical-align:top;">
                                    @foreach ($grid['cells'][$dayKey][$slot] ?? [] as $line)
                                        <div>{{ $line }}</div>
                                    @endforeach
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament-panels::page>
