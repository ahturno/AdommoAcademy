<?php

namespace App\Filament\Resources;

use App\Enums\EnrollmentStatus;
use App\Filament\Resources\StudentEnrollmentResource\Pages;
use App\Modules\Admission\Models\StudentEnrollment;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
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

    protected static string|\UnitEnum|null $navigationGroup = 'Admission Management';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Admission';

    protected static ?string $pluralModelLabel = 'Admission List';

    protected static ?string $navigationLabel = 'Admission List';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),
            Select::make('student_id')->label('Student')->relationship('student', 'name_en')->required()->searchable()->preload(),
            Select::make('batch_id')->label('Batch')->relationship('batch', 'name')->required()->searchable()->preload(),
            Select::make('academic_session_id')->label('Academic Session')->relationship('academicSession', 'name')->required()->preload(),
            Select::make('status')->label('Status')->options(EnrollmentStatus::options())->default('active')->required(),
            DatePicker::make('enrolled_on')->label('Admission Date')->required()->default(now()),
            DatePicker::make('left_on')->label('Leaving Date'),
            TextInput::make('monthly_fee_amount')->label('Monthly Fee (override)')->numeric()->prefix('Tk '),
            TextInput::make('discount_percent')->label('Discount (%)')->numeric()->default(0),
            TextInput::make('roll_number')->label('Roll Number')->numeric(),
            Textarea::make('transfer_reason')->label('Transfer/Leaving Reason'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.name_en')->label('Student')->searchable()->sortable(),
                TextColumn::make('student.student_code')->label('Code')->searchable(),
                TextColumn::make('batch.name')->label('Batch')->searchable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => match ($state) {
                        EnrollmentStatus::Active => 'success',
                        EnrollmentStatus::Waitlisted => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('enrolled_on')->label('Admission Date')->date('d/m/Y')->sortable(),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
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
