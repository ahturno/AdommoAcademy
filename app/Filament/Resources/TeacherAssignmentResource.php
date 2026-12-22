<?php
namespace App\Filament\Resources;
use App\Filament\Resources\TeacherAssignmentResource\Pages;
use App\Modules\Hr\Models\TeacherAssignment;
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

class TeacherAssignmentResource extends Resource {
    protected static ?string $model = TeacherAssignment::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-plus';
    protected static string|\UnitEnum|null $navigationGroup = 'Teachers Management';
    protected static ?int $navigationSort = 4;
    protected static ?string $navigationLabel = 'Assign Subject & Payment';
    public static function form(Schema $schema): Schema { return $schema->components([Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),Select::make('teacher_id')->label('Teacher')->relationship('teacher','name')->required()->searchable()->preload(),Select::make('batch_id')->label('Batch')->relationship('batch','name')->searchable()->preload(),Select::make('subject_id')->label('Subject')->relationship('subject','name')->searchable()->preload(),Select::make('payment_type')->label('Payment Type')->options(\App\Enums\SalaryPaymentType::options()),TextInput::make('rate_amount')->label('Rate')->numeric()->prefix('Tk '),DatePicker::make('starts_on')->label('Start Date')->required()->default(now()),Select::make('status')->label('Status')->options(['active'=>'Active','inactive'=>'Inactive'])->default('active')]); }
    public static function table(Table $table): Table {
        return $table->columns([TextColumn::make('teacher.name')->label('Teacher')->searchable(),TextColumn::make('batch.name')->label('Batch'),TextColumn::make('subject.name')->label('Subject'),TextColumn::make('rate_amount')->label('Rate')->money('BDT'),TextColumn::make('status')->label('Status')->badge()])->recordActions([EditAction::make()->label('Edit')]);
    }
    public static function getPages(): array {
        return ['index'=>Pages\ListRecordsPage::route('/'),'create'=>Pages\CreateRecordPage::route('/create'),'edit'=>Pages\EditRecordPage::route('/{record}/edit')];
    }
}
