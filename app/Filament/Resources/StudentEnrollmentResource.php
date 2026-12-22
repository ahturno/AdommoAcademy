<?php

namespace App\Filament\Resources;

use App\Enums\EnrollmentStatus;
use App\Filament\Resources\StudentEnrollmentResource\Pages;
use App\Modules\Admission\Models\StudentEnrollment;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StudentEnrollmentResource extends Resource
{
    protected static ?string $model = StudentEnrollment::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|\UnitEnum|null $navigationGroup = 'ভর্তি ও শিক্ষার্থী';

    protected static ?int $navigationSort = 9;

    protected static ?string $modelLabel = 'ভর্তি (Enrollment)';

    protected static ?string $pluralModelLabel = 'ভর্তিসমূহ';

    protected static ?string $navigationLabel = 'ভর্তিসমূহ';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('institute_id')->label('প্রতিষ্ঠান')->relationship('institute', 'name')->required()->searchable()->preload(),
            Select::make('student_id')->label('শিক্ষার্থী')->relationship('student', 'name_en')->required()->searchable()->preload(),
            Select::make('batch_id')->label('ব্যাচ')->relationship('batch', 'name')->required()->searchable()->preload(),
            Select::make('academic_session_id')->label('শিক্ষাবর্ষ')->relationship('academicSession', 'name')->required()->preload(),
            Select::make('status')->label('অবস্থা')->options(EnrollmentStatus::options())->default('active')->required(),
            DatePicker::make('enrolled_on')->label('ভর্তির তারিখ')->required()->default(now()),
            DatePicker::make('left_on')->label('ছাড়ার তারিখ'),
            TextInput::make('monthly_fee_amount')->label('মাসিক ফি (override)')->numeric()->prefix('৳'),
            TextInput::make('discount_percent')->label('ছাড় (%)')->numeric()->default(0),
            TextInput::make('roll_number')->label('রোল নম্বর')->numeric(),
            Textarea::make('transfer_reason')->label('স্থানান্তর/ছাড়ার কারণ'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.name_en')->label('শিক্ষার্থী')->searchable()->sortable(),
                TextColumn::make('student.student_code')->label('কোড')->searchable(),
                TextColumn::make('batch.name')->label('ব্যাচ')->searchable(),
                TextColumn::make('status')->label('অবস্থা')->badge()
                    ->color(fn ($state) => match ($state) {
                        EnrollmentStatus::Active => 'success',
                        EnrollmentStatus::Waitlisted => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('enrolled_on')->label('ভর্তির তারিখ')->date('d/m/Y')->sortable(),
            ])
            ->recordActions([
                EditAction::make()->label('সম্পাদনা'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStudentEnrollments::route('/'),
            'create' => Pages\CreateStudentEnrollment::route('/create'),
            'edit' => Pages\EditStudentEnrollment::route('/{record}/edit'),
        ];
    }
}
