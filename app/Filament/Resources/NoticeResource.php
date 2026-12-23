<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NoticeResource\Pages;
use App\Modules\Platform\Models\Notice;
use App\Support\TenantContext;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use App\Modules\Platform\Services\NoticeService;
use Filament\Notifications\Notification;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class NoticeResource extends Resource
{
    protected static ?string $model = Notice::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|\UnitEnum|null $navigationGroup = 'Notice';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Notice List';

    protected static ?string $pluralModelLabel = 'Notices';

    protected static ?string $modelLabel = 'Notice';

    public const AUDIENCES = [
        'all' => 'Everyone',
        'students' => 'Students',
        'guardians' => 'Guardians',
        'teachers' => 'Teachers',
        'staff' => 'Staff',
        'batch' => 'One Batch',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => TenantContext::resolveId()),
            Hidden::make('created_by')->default(fn () => auth()->id()),
            TextInput::make('title')->label('Title')->required()->maxLength(200),
            Textarea::make('body')->label('Notice Body')->required()->rows(5),
            Select::make('notice_category_id')->label('Category')->searchable()->preload()
                ->relationship('category', 'name', modifyQueryUsing: fn ($query) => $query
                    ->where('institute_id', TenantContext::resolveId() ?? 0)->orderBy('name')),
            Select::make('audience')->label('Audience')->options(self::AUDIENCES)
                ->default('all')->required()->live()
                ->afterStateUpdated(function ($state, Set $set) {
                    if ($state === 'all') {
                        $set('branch_id', null);
                    }
                    if ($state !== 'batch') {
                        $set('batch_id', null);
                    }
                }),
            // Branch narrows the audience (and the batch list); hidden for
            // "Everyone", where a branch would contradict the audience.
            Select::make('branch_id')->label('Branch (optional)')->searchable()->live()
                ->visible(fn (Get $get) => $get('audience') !== 'all')
                ->relationship('branch', 'name', modifyQueryUsing: fn ($query) => $query
                    ->where('institute_id', TenantContext::resolveId() ?? 0)->orderBy('name'))
                ->afterStateUpdated(fn (Set $set) => $set('batch_id', null)),
            Select::make('batch_id')->label('Batch')->searchable()
                ->visible(fn (Get $get) => $get('audience') === 'batch')
                ->required(fn (Get $get) => $get('audience') === 'batch')
                ->relationship('batch', 'name', modifyQueryUsing: fn ($query, Get $get) => $query
                    ->where('institute_id', TenantContext::resolveId() ?? 0)
                    ->when($get('branch_id'), fn ($q, $branchId) => $q->where('branch_id', $branchId))
                    ->orderBy('name')),
            Select::make('status')->label('Status')->required()->default('draft')
                ->options(['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']),
            DateTimePicker::make('published_at')->label('Publish Date & Time')
                ->default(now())->seconds(false)
                ->helperText('Leave as now to publish immediately when status is Published.'),
            DatePicker::make('expires_on')->label('Expiry Date')
                ->helperText('After this date the notice is no longer shown. Keep it on or after the publish date.'),
            Toggle::make('send_sms')->label('Send SMS with this notice')->default(false)
                ->helperText('When published, SMS is queued once for the selected audience (log mode until the gateway is connected). SMS credits apply.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Title')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Category')->placeholder('—'),
                TextColumn::make('audience')->label('Audience')->badge()
                    ->formatStateUsing(fn ($state) => self::AUDIENCES[$state] ?? $state),
                TextColumn::make('branch.name')->label('Branch')->placeholder('—')->toggleable(),
                TextColumn::make('batch.name')->label('Batch')->placeholder('—'),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => match ($state) {
                        'published' => 'success',
                        'archived' => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('published_at')->label('Published')->dateTime('d/m/Y H:i')
                    ->sortable()->placeholder('—'),
                TextColumn::make('expires_on')->label('Expires')->date('d/m/Y')->placeholder('—'),
                IconColumn::make('send_sms')->label('SMS')->boolean(),
                TextColumn::make('sms_queued_count')->label('SMS Queued')->placeholder('—')
                    ->formatStateUsing(fn ($state, $record) => $record->sms_dispatched_at ? (string) $state : '—'),
            ])
            ->filters([
                SelectFilter::make('audience')->label('Audience')->options(self::AUDIENCES),
                SelectFilter::make('status')->label('Status')
                    ->options(['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']),
                SelectFilter::make('notice_category_id')->label('Category')
                    ->relationship('category', 'name', modifyQueryUsing: fn ($query) => $query
                        ->where('institute_id', TenantContext::resolveId() ?? 0)->orderBy('name')),
                SelectFilter::make('branch_id')->label('Branch')
                    ->relationship('branch', 'name', modifyQueryUsing: fn ($query) => $query
                        ->where('institute_id', TenantContext::resolveId() ?? 0)->orderBy('name')),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('sendSms')->label('Send SMS Now')->icon('heroicon-o-chat-bubble-left-right')
                    ->visible(fn ($record) => $record->send_sms && $record->status === 'published' && ! $record->sms_dispatched_at)
                    ->requiresConfirmation()
                    ->modalDescription('Queue SMS for this notice audience now? SMS credits apply.')
                    ->action(function ($record) {
                        $result = app(NoticeService::class)->dispatchSms($record);
                        if ($result['queued'] > 0) {
                            Notification::make()->title("Notice SMS queued for {$result['queued']} recipient(s)")->success()->send();
                        }
                        foreach ($result['warnings'] as $warning) {
                            Notification::make()->title('Notice SMS')->body($warning)->warning()->send();
                        }
                        if ($result['queued'] === 0 && $result['warnings'] === []) {
                            Notification::make()->title('Nothing to send')->body('This notice was already dispatched or is not published with SMS on.')->warning()->send();
                        }
                    }),
                EditAction::make()->label('Edit'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNotices::route('/'),
            'create' => Pages\CreateNotice::route('/create'),
            'edit' => Pages\EditNotice::route('/{record}/edit'),
        ];
    }
}
