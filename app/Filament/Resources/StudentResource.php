<?php

namespace App\Filament\Resources;

use App\Enums\AdmissionType;
use App\Enums\BloodGroup;
use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Filament\Resources\StudentResource\Pages;
use App\Modules\Admission\Models\Student;
use App\Modules\Admission\Services\AdmissionService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user';

    protected static string|\UnitEnum|null $navigationGroup = 'ভর্তি ও শিক্ষার্থী';

    protected static ?int $navigationSort = 7;

    protected static ?string $modelLabel = 'শিক্ষার্থী';

    protected static ?string $pluralModelLabel = 'শিক্ষার্থীগণ';

    protected static ?string $navigationLabel = 'শিক্ষার্থীগণ';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute', 'name')->required()->searchable()->preload(),
            Select::make('branch_id')->label('শাখা')->relationship('branch', 'name')->required()->searchable()->preload(),
            TextInput::make('student_code')->label('শিক্ষার্থী কোড')->required()->maxLength(40)
                ->helperText('সাধারণ ভর্তিতে AdmissionService দিয়ে auto তৈরি হয়।'),
            TextInput::make('name_en')->label('নাম (English)')->required()->maxLength(150),
            TextInput::make('name_bn')->label('নাম (বাংলা)')->maxLength(150),
            Select::make('gender')->label('লিঙ্গ')->options(Gender::options()),
            DatePicker::make('date_of_birth')->label('জন্ম তারিখ'),
            Select::make('blood_group')->label('রক্তের গ্রুপ')->options(BloodGroup::options()),
            TextInput::make('phone')->label('ফোন')->tel()->maxLength(30),
            TextInput::make('whatsapp_phone')->label('WhatsApp নম্বর')->tel()->maxLength(30),
            TextInput::make('email')->label('ইমেইল')->email()->maxLength(150),
            Textarea::make('present_address')->label('বর্তমান ঠিকানা'),
            Textarea::make('permanent_address')->label('স্থায়ী ঠিকানা'),
            TextInput::make('previous_school')->label('আগের স্কুল/কলেজ')->maxLength(200),
            DatePicker::make('admission_date')->label('ভর্তির তারিখ')->required()->default(now()),
            Select::make('admission_type')->label('ভর্তির ধরন')->options(AdmissionType::options())->default('regular')->required(),
            Select::make('status')->label('অবস্থা')->options(StudentStatus::options())->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student_code')->label('কোড')->searchable()->sortable(),
                TextColumn::make('name_en')->label('নাম')->searchable()->sortable(),
                TextColumn::make('name_bn')->label('বাংলা নাম')->searchable(),
                TextColumn::make('phone')->label('ফোন')->searchable(),
                TextColumn::make('branch.name')->label('শাখা'),
                TextColumn::make('status')->label('অবস্থা')->badge()
                    ->color(fn ($state) => $state === StudentStatus::Active ? 'success' : 'warning')
                    ->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->recordActions([
                EditAction::make()->label('সম্পাদনা'),
                Action::make('deactivate')
                    ->label('ডিঅ্যাক্টিভেট')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('শিক্ষার্থী ডিঅ্যাক্টিভেট করবেন?')
                    ->modalDescription('Batch থেকে সরিয়ে দেওয়া হবে, কিন্তু পুরনো history থেকে যাবে। পরে আবার active করা যাবে।')
                    ->visible(fn (Student $record) => $record->status === StudentStatus::Active)
                    ->action(function (Student $record) {
                        app(AdmissionService::class)->deactivate($record);
                        Notification::make()->title('শিক্ষার্থী ডিঅ্যাক্টিভেট হয়েছে')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStudents::route('/'),
            'create' => Pages\CreateStudent::route('/create'),
            'edit' => Pages\EditStudent::route('/{record}/edit'),
        ];
    }
}
