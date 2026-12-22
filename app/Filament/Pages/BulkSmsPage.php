<?php

namespace App\Filament\Pages;

use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Batch;
use App\Modules\Platform\Models\Institute;
use App\Modules\Sms\Models\SmsTemplate;
use App\Modules\Sms\Services\SmsService;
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
 * Bulk SMS: batch/class বেছে guardian-দের SMS queue করা।
 * Gateway না থাকলে log mode — আসল SMS যায় না, queue-তে জমা থাকে।
 */
class BulkSmsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static string|\UnitEnum|null $navigationGroup = 'SMS';

    protected static ?int $navigationSort = 25;

    protected static ?string $navigationLabel = 'Bulk SMS পাঠান';

    protected static ?string $title = 'Bulk SMS পাঠান (অভিভাবকদের)';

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
                Select::make('institute_id')->label('প্রতিষ্ঠান')->required()->live()
                    ->options(fn () => Institute::query()->pluck('name', 'id'))
                    ->helperText(function (Get $get) {
                        if (! $get('institute_id')) {
                            return 'প্রতিষ্ঠান বাছলে SMS ব্যালেন্স দেখা যাবে।';
                        }
                        $wallet = app(SmsService::class)->ensureWallet(Institute::findOrFail($get('institute_id')));

                        return "SMS ব্যালেন্স: {$wallet->balance_credits} credit".($wallet->isLowBalance() ? ' — ব্যালেন্স কম!' : '');
                    }),
                Select::make('audience_type')->label('কাদের পাঠাবেন')->required()->live()
                    ->options(['batch' => 'একটি ব্যাচের অভিভাবক', 'class' => 'একটি ক্লাসের সব ব্যাচের অভিভাবক']),
                Select::make('batch_id')->label('ব্যাচ')->searchable()
                    ->visible(fn (Get $get) => $get('audience_type') === 'batch')
                    ->required(fn (Get $get) => $get('audience_type') === 'batch')
                    ->options(fn (Get $get) => Batch::withoutGlobalScopes()
                        ->when($get('institute_id'), fn ($q) => $q->where('institute_id', $get('institute_id')))
                        ->pluck('name', 'id')),
                Select::make('academic_class_id')->label('ক্লাস')->searchable()
                    ->visible(fn (Get $get) => $get('audience_type') === 'class')
                    ->required(fn (Get $get) => $get('audience_type') === 'class')
                    ->options(fn (Get $get) => AcademicClass::withoutGlobalScopes()
                        ->when($get('institute_id'), fn ($q) => $q->where('institute_id', $get('institute_id')))
                        ->pluck('name', 'id')),
                TextInput::make('title')->label('শিরোনাম (ইতিহাসে দেখার জন্য)')->maxLength(200),
                Select::make('sms_template_id')->label('টেমপ্লেট থেকে নিন (ঐচ্ছিক)')->live()
                    ->options(fn (Get $get) => SmsTemplate::withoutGlobalScopes()
                        ->when($get('institute_id'), fn ($q) => $q->where('institute_id', $get('institute_id')))
                        ->where('is_active', true)->pluck('name', 'id'))
                    ->afterStateUpdated(function ($state, Set $set) {
                        if ($state && $template = SmsTemplate::withoutGlobalScopes()->find($state)) {
                            $set('body', $template->body);
                        }
                    }),
                Textarea::make('body')->label('SMS-এর লেখা')->required()->rows(4)
                    ->helperText('Placeholder: {{student_name}}, {{guardian_name}}, {{batch_name}}, {{institute_name}}। বাংলা SMS ৭০ অক্ষরে ১ credit, প্রতি প্রাপকের জন্য আলাদা credit কাটবে।'),
            ]);
    }

    public function submit(): void
    {
        $data = $this->form->getState();
        $institute = Institute::findOrFail($data['institute_id']);
        $sms = app(SmsService::class);

        if ($data['audience_type'] === 'class') {
            $class = AcademicClass::withoutGlobalScopes()->findOrFail($data['academic_class_id']);
            $recipients = $sms->guardianRecipientsForClass($institute, $class);
            $audienceFilter = ['academic_class_id' => $class->id];
        } else {
            $batch = Batch::withoutGlobalScopes()->findOrFail($data['batch_id']);
            $recipients = $sms->guardianRecipientsForBatch($batch);
            $audienceFilter = ['batch_id' => $batch->id];
        }

        if ($recipients === []) {
            Notification::make()->title('কোনো অভিভাবকের নম্বর পাওয়া যায়নি')
                ->body('সক্রিয় শিক্ষার্থী ও অভিভাবকের ফোন নম্বর আছে কিনা দেখুন।')->warning()->send();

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
            ->title("SMS queue হয়েছে: {$result['queued']} জন, বাদ {$result['skipped']} জন, খরচ {$result['credits_used']} credit")
            ->body(implode(' ', array_merge(
                $result['warnings'],
                ['Gateway চালু না থাকলে SMS log mode-এ queue-তেই থাকবে, আসল SMS যাবে না।'],
            )))
            ->success()->send();
    }
}
