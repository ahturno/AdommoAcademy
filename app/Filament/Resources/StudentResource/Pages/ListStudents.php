<?php

namespace App\Filament\Resources\StudentResource\Pages;

use App\Filament\Resources\StudentResource;
use App\Modules\Admission\Models\Student;
use App\Support\TenantContext;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->kpiActions(),
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->exportCsv()),
            CreateAction::make()->label('Add New'),
        ];
    }

    /**
     * KPI counters shown as read-only header actions (tenant-scoped).
     * A separate header widget class is outside this change's file list,
     * so the counts ride in the header actions area instead.
     *
     * @return list<Action>
     */
    private function kpiActions(): array
    {
        $base = fn () => Student::withoutGlobalScopes()
            ->when(TenantContext::resolveId(), fn ($q, $id) => $q->where('institute_id', $id));

        $kpis = [
            ['totalStudents', 'Total', $base()->count(), 'primary'],
            ['activeStudents', 'Active', $base()->where('status', 'active')->count(), 'success'],
            ['deactiveStudents', 'Deactive', $base()->whereIn('status', ['inactive', 'deactivated'])->count(), 'danger'],
            ['maleStudents', 'Male', $base()->where('gender', 'male')->count(), 'info'],
            ['femaleStudents', 'Female', $base()->where('gender', 'female')->count(), 'warning'],
        ];

        return array_map(
            fn (array $kpi) => Action::make($kpi[0])
                ->label($kpi[1].': '.number_format($kpi[2]))
                ->color($kpi[3])
                ->disabled(),
            $kpis,
        );
    }

    /** Download the currently filtered (or all tenant) students as CSV. */
    private function exportCsv(): StreamedResponse
    {
        $query = $this->getFilteredTableQuery()
            ?? Student::withoutGlobalScopes()
                ->when(TenantContext::resolveId(), fn ($q, $id) => $q->where('institute_id', $id));

        $filename = 'students-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Bengali names open correctly in Excel.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Student Code', 'Name (English)', 'Name (Bengali)', 'Father Name', 'Mother Name',
                'Gender', 'Date of Birth', 'Religion', 'Blood Group', 'Nationality',
                'Birth Certificate No', 'NID Number', 'Phone', 'WhatsApp', 'Email',
                'Present Address', 'Permanent Address', 'Previous School', 'Branch',
                'Admission Date', 'Admission Type', 'Status', 'Referred By',
            ]);

            $query->with('branch')->orderBy('name_en')->chunk(500, function ($students) use ($out) {
                foreach ($students as $student) {
                    fputcsv($out, [
                        $student->student_code,
                        $student->name_en,
                        $student->name_bn,
                        $student->father_name,
                        $student->mother_name,
                        $student->gender?->label() ?? $student->gender,
                        $student->date_of_birth?->format('Y-m-d'),
                        $student->religion,
                        $student->blood_group?->label() ?? $student->blood_group,
                        $student->nationality,
                        $student->birth_certificate_no,
                        $student->nid_number,
                        $student->phone,
                        $student->whatsapp_phone,
                        $student->email,
                        $student->present_address,
                        $student->permanent_address,
                        $student->previous_school,
                        $student->branch?->name,
                        $student->admission_date?->format('Y-m-d'),
                        $student->admission_type?->label() ?? $student->admission_type,
                        $student->status?->label() ?? $student->status,
                        $student->referred_by,
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
