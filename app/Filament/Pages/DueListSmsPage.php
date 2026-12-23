<?php
namespace App\Filament\Pages;
use App\Enums\SmsTriggerType;
use App\Filament\Support\BaseFormPage;
use App\Modules\Fee\Models\FeeInvoice;
use App\Modules\Sms\Services\SmsService;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
class DueListSmsPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static string|\UnitEnum|null $navigationGroup = 'SMS';
    protected static ?int $navigationSort = 20;
    protected static ?string $navigationLabel = 'Due List SMS';
    protected static ?string $title = 'Due List SMS';
    protected static ?string $slug = 'due-list-sms';
    public string $submitLabel = 'Send Due Reminder SMS';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Placeholder::make('note')->label('Due reminder')->content('SMS will be queued (log mode without a gateway) to guardians of students with due amount.'),
        Select::make('batch_id')->label('Batch (empty = all batches)')->searchable()->options(fn () => $this->batchOptions()),
        TextInput::make('min_due')->label('Minimum Due (Tk)')->numeric()->default(1)->minValue(0),
        Textarea::make('message')->label('Message (use {name} and {due})')->rows(3)
            ->default('Dear guardian, {name} has a due of Tk {due}. Please pay soon. - ADOMMO Academy'),
    ]); }
    private function dueInvoices() {
        return FeeInvoice::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->where('due_amount','>',0)->with(['student'=>fn($q)=>$q->withoutGlobalScopes()])->get()
            ->groupBy('student_id')
            ->filter(fn ($invoices) => (float) $invoices->sum('due_amount') >= (float) ($this->data['min_due'] ?? 1))
            ->filter(function ($invoices) {
                $batchId = $this->data['batch_id'] ?? null;
                if (! $batchId) return true;
                return \App\Modules\Admission\Models\StudentEnrollment::withoutGlobalScopes()
                    ->where('student_id', $invoices->first()->student_id)
                    ->where('batch_id', $batchId)->where('status', 'active')->exists();
            });
    }
    public function submit(): void {
        $institute = $this->institute(); if (! $institute) { $this->fail('No institute found.'); return; }
        $template = $this->form->getState()['message'] ?? '';
        $sent = 0;
        foreach ($this->dueInvoices() as $invoices) {
            $student = $invoices->first()->student; if (! $student) continue;
            $due = (float) $invoices->sum('due_amount');
            $body = str_replace(['{name}','{due}'], [$student->name_en, number_format($due,2)], $template);
            $phones = $student->guardians()->wherePivot('receives_sms', true)->pluck('guardians.phone')->all();
            if ($phones === [] && $student->phone) $phones = [$student->phone];
            foreach ($phones as $phone) {
                try { app(SmsService::class)->queueMessage($institute, $phone, $body, SmsTriggerType::Manual, ['student_id' => $student->id]); $sent++; }
                catch (\Throwable) { break; }
            }
        }
        \App\Modules\Platform\Models\ActivityLog::record($institute->id, 'SMS Sent', "Due reminder SMS — {$sent} SMS queued");
        $this->ok("Due reminder SMS queued: {$sent} message(s).");
    }
    public function tableData(): ?array {
        $rows = $this->dueInvoices()->map(function ($invoices) {
            $s = $invoices->first()->student;
            return [$s?->student_code ?? '-', $s?->name_en ?? '-', 'Tk '.number_format((float)$invoices->sum('due_amount'),2)];
        })->values()->all();
        return ['headers'=>['Code','Student','Total Due'],'rows'=>$rows];
    }
}
