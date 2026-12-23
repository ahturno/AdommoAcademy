<?php

namespace App\Filament\Pages;

use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Batch;
use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Models\SmsTemplate;
use App\Modules\Sms\Services\SmsService;
use App\Support\TenantContext;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * Bulk SMS: queue SMS to guardians by batch/class.
 * Without a gateway it stays queued in log mode; no real SMS is sent.
 */
class BulkSmsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static string|\UnitEnum|null $navigationGroup = 'SMS';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Bulk SMS';

    protected static ?string $title = 'Send Bulk SMS (to Guardians)';

    protected static ?string $slug = 'bulk-sms';

    protected string $view = 'filament.pages.bulk-sms';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['audience_type' => 'batch']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Placeholder::make('sms_balance')->label('SMS Balance')
                    ->content(function () {
                        $id = TenantContext::resolveId();
                        if (! $id) return 'No institute found.';
                        $wallet = app(SmsService::class)->ensureWallet(Institute::findOrFail($id));
                        return "{$wallet->balance_credits} credits".($wallet->isLowBalance() ? ' — low balance!' : '');
                    }),
                Select::make('audience_type')->label('Send To')->required()->live()
                    ->options(['all' => 'Guardians of all active students', 'batch' => 'Guardians of a batch', 'class' => 'Guardians of all batches in a class']),
                Select::make('batch_id')->label('Batch')->searchable()->live()
                    ->visible(fn (Get $get) => $get('audience_type') === 'batch')
                    ->required(fn (Get $get) => $get('audience_type') === 'batch')
                    ->options(fn (Get $get) => Batch::withoutGlobalScopes()
                        ->when(TenantContext::resolveId(), fn ($q, $id) => $q->where('institute_id', $id))
                        ->pluck('name', 'id')),
                Select::make('academic_class_id')->label('Class')->searchable()->live()
                    ->visible(fn (Get $get) => $get('audience_type') === 'class')
                    ->required(fn (Get $get) => $get('audience_type') === 'class')
                    ->options(fn (Get $get) => AcademicClass::withoutGlobalScopes()
                        ->when(TenantContext::resolveId(), fn ($q, $id) => $q->where('institute_id', $id))
                        ->pluck('name', 'id')),
                TextInput::make('title')->label('Title (shown in history)')->maxLength(200),
                Select::make('sms_template_id')->label('Use a Template (optional)')->live()
                    ->options(fn (Get $get) => SmsTemplate::withoutGlobalScopes()
                        ->when(TenantContext::resolveId(), fn ($q, $id) => $q->where('institute_id', $id))
                        ->where('is_active', true)->pluck('name', 'id'))
                    ->afterStateUpdated(function ($state, Set $set) {
                        $template = $state ? SmsTemplate::withoutGlobalScopes()
                            ->where('institute_id', TenantContext::resolveId() ?? 0)
                            ->find($state) : null;
                        if ($template) {
                            $set('body', $template->body);
                        }
                    }),
                Textarea::make('body')->label('SMS Text')->required()->rows(4)->live()
                    ->helperText('Placeholders: {{student_name}}, {{guardian_name}}, {{batch_name}}, {{institute_name}}. A Bengali SMS uses 1 credit per 70 characters (160 for English), charged separately for each recipient.'),
                Placeholder::make('sms_estimate')->label('Characters & Estimated Cost')
                    ->content(fn (Get $get) => $this->estimateText($get)),
            ]);
    }

    /** Live character / parts / recipients / total-credits estimate. */
    private function estimateText(Get $get): string
    {
        $body = (string) ($get('body') ?? '');
        $recipients = $this->recipientCount(
            (string) ($get('audience_type') ?? 'batch'),
            $get('batch_id') ? (int) $get('batch_id') : null,
            $get('academic_class_id') ? (int) $get('academic_class_id') : null,
        );
        $estimate = SmsService::estimateCredits($body, $recipients ?? 0);
        $encoding = $estimate['unicode'] ? 'Bengali/Unicode' : 'English';
        $multiPartNote = $estimate['parts_per_recipient'] > 1
            ? ' (multi-part SMS: '.($estimate['unicode'] ? 67 : 153).' characters per extra part)'
            : '';

        if ($recipients === null) {
            return "{$estimate['characters']} characters ({$encoding}, {$estimate['chars_per_part']} per part) — "
                ."{$estimate['parts_per_recipient']} part(s) per recipient{$multiPartNote}. "
                .'Select the audience above to see the recipient count and total cost.';
        }

        return "{$estimate['characters']} characters ({$encoding}, {$estimate['chars_per_part']} per part) — "
            ."{$estimate['parts_per_recipient']} part(s) per recipient{$multiPartNote} × "
            ."{$estimate['recipients']} recipient(s) = {$estimate['total_credits']} credits total. "
            .'Placeholder text ({{student_name}} etc.) is replaced per recipient, so the final charge can differ slightly.';
    }

    /** Estimated guardian recipients for the chosen audience; null if not chosen yet. */
    private function recipientCount(string $audienceType, ?int $batchId, ?int $classId): ?int
    {
        $instituteId = TenantContext::resolveId();
        if (! $instituteId) {
            return null;
        }
        $institute = Institute::withoutGlobalScopes()->find($instituteId);
        if (! $institute) {
            return null;
        }
        $sms = app(SmsService::class);

        return match ($audienceType) {
            'all' => count($sms->guardianRecipientsForInstitute($institute)),
            'class' => $classId
                ? count($sms->guardianRecipientsForClass($institute,
                    AcademicClass::withoutGlobalScopes()->where('institute_id', $instituteId)->find($classId)
                        ?? new AcademicClass))
                : null,
            default => $batchId
                ? count($sms->guardianRecipientsForBatch(
                    Batch::withoutGlobalScopes()->where('institute_id', $instituteId)->find($batchId)
                        ?? new Batch))
                : null,
        };
    }

    public function submit(): void
    {
        $data = $this->form->getState();
        $institute = Institute::withoutGlobalScopes()->findOrFail(TenantContext::resolveId());
        $sms = app(SmsService::class);

        if ($data['audience_type'] === 'all') {
            $recipients = $sms->guardianRecipientsForInstitute($institute);
            $audienceFilter = ['scope' => 'all'];
        } elseif ($data['audience_type'] === 'class') {
            $class = AcademicClass::withoutGlobalScopes()
                ->where('institute_id', $institute->id)->findOrFail($data['academic_class_id']);
            $recipients = $sms->guardianRecipientsForClass($institute, $class);
            $audienceFilter = ['academic_class_id' => $class->id];
        } else {
            $batch = Batch::withoutGlobalScopes()
                ->where('institute_id', $institute->id)->findOrFail($data['batch_id']);
            $recipients = $sms->guardianRecipientsForBatch($batch);
            $audienceFilter = ['batch_id' => $batch->id];
        }

        if ($recipients === []) {
            Notification::make()->title('No guardian phone number found')
                ->body('Check that active students and guardian phone numbers exist.')->warning()->send();

            return;
        }

        $result = $sms->sendBulk($institute, $recipients, $data['body'], [
            'title' => $data['title'] ?? null,
            'audience_type' => $data['audience_type'],
            'audience_filter' => $audienceFilter,
            'sms_template_id' => $data['sms_template_id'] ?? null,
            'created_by' => auth()->id(),
        ]);

        Notification::make()
            ->title("SMS queued: {$result['queued']} recipients, skipped {$result['skipped']}, cost {$result['credits_used']} credits")
            ->body(implode(' ', array_merge(
                $result['warnings'],
                ['If the gateway is not active, SMS will stay queued in log mode and no real SMS will be sent.'],
            )))
            ->success()->send();
    }
}
