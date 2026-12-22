<x-filament-panels::page>
    <form class="space-y-6">
        {{ $this->form }}
    </form>
    @php($report = $this->report())
    @if($report)
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-top:1.5rem;">
            <div style="border:1px solid #ddd;border-radius:12px;padding:1rem;">
                <div style="color:#666;">Student</div>
                <div style="font-weight:700;font-size:1.2rem;">{{ $report['student']->name_en }}</div>
                <div>{{ $report['student']->student_code }}</div>
            </div>
            <div style="border:1px solid #ddd;border-radius:12px;padding:1rem;">
                <div style="color:#666;">Attendance</div>
                <div style="font-weight:700;font-size:1.2rem;">{{ $report['attendance_percent'] }}%</div>
                <div>{{ $report['attendance_present'] }} / {{ $report['attendance_total'] }} days present</div>
            </div>
            <div style="border:1px solid #ddd;border-radius:12px;padding:1rem;">
                <div style="color:#666;">Fee Due</div>
                <div style="font-weight:700;font-size:1.2rem;">BDT {{ number_format($report['fee_due'], 2) }}</div>
                <div>Paid: BDT {{ number_format($report['fee_paid'], 2) }}</div>
            </div>
        </div>
        <h3 style="font-weight:700;margin:1.5rem 0 .5rem;">Exam Results</h3>
        @if($report['results']->isEmpty())
            <p>No exam results yet.</p>
        @else
            <table style="width:100%;border-collapse:collapse;">
                <thead><tr>
                    <th style="text-align:left;border-bottom:1px solid #ddd;padding:.5rem;">Exam</th>
                    <th style="text-align:left;border-bottom:1px solid #ddd;padding:.5rem;">Subjects</th>
                    <th style="text-align:left;border-bottom:1px solid #ddd;padding:.5rem;">Total</th>
                    <th style="text-align:left;border-bottom:1px solid #ddd;padding:.5rem;">Full Marks</th>
                </tr></thead>
                <tbody>
                @foreach($report['results'] as $row)
                    <tr>
                        <td style="padding:.5rem;border-bottom:1px solid #eee;">{{ $row['exam'] }}</td>
                        <td style="padding:.5rem;border-bottom:1px solid #eee;">{{ $row['subjects'] }}</td>
                        <td style="padding:.5rem;border-bottom:1px solid #eee;">{{ $row['total'] }}</td>
                        <td style="padding:.5rem;border-bottom:1px solid #eee;">{{ $row['full'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    @else
        <p style="margin-top:1rem;">Select a student to see the report.</p>
    @endif
</x-filament-panels::page>
