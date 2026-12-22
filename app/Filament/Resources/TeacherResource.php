<?php
namespace App\Filament\Resources;
use App\Filament\Resources\TeacherResource\Pages;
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
class TeacherResource extends Resource {
 protected static ?string $model = \App\Modules\Hr\Models\Teacher::class;
 protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';
 protected static string|\UnitEnum|null $navigationGroup = 'Teachers Management';
 protected static ?int $navigationSort = 1;
 protected static ?string $navigationLabel = 'Teachers List';
 protected static ?string $pluralModelLabel = 'Teachers';
 protected static ?string $modelLabel = 'Teacher';
 public static function form(Schema $schema): Schema { return $schema->components([Hidden::make('institute_id')->default(fn () => \App\Support\TenantContext::resolveId()),TextInput::make('teacher_code')->label('Teacher Code')->required(),TextInput::make('name')->label('Name (English)')->required(),TextInput::make('name_bn')->label('Name (Bengali)'),TextInput::make('phone')->label('Phone')->tel(),TextInput::make('email')->label('Email')->email(),TextInput::make('designation')->label('Designation'),DatePicker::make('joined_on')->label('Joining Date'),Select::make('status')->label('Status')->options(\App\Enums\TeacherStatus::options())->required()]); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('teacher_code')->label('Code')->searchable(),TextColumn::make('name')->label('Name')->searchable(),TextColumn::make('phone')->label('Phone'),TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn($s)=>$s?->label())])->recordActions([EditAction::make()->label('Edit')]); }
 public static function getPages(): array { return ['index'=>Pages\ListTeachers::route('/'),'create'=>Pages\CreateTeacher::route('/create'),'edit'=>Pages\EditTeacher::route('/{record}/edit')]; }
}
