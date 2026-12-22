<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendanceSessionResource\Pages;
use App\Modules\Attendance\Models\AttendanceSession;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Attendance history — use the "Mark Attendance" page to take new attendance */
class AttendanceSessionResource extends Resource
{
    protected static ?string $model = AttendanceSession::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|\UnitEnum|null $navigationGroup = 'Student Attendance';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Attendance';

    protected static ?string $pluralModelLabel = 'Attendance List';

    protected static ?string $navigationLabel = 'Attendance List';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount([
                'records as present_count' => fn ($q) => $q->whereIn('status', ['present', 'late']),
                'records as absent_count' => fn ($q) => $q->where('status', 'absent'),
                'records as total_count',
            ]))
            ->columns([
                TextColumn::make('attendance_date')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('batch.name')->label('Batch')->searchable(),
                TextColumn::make('subject.name')->label('Subject')->placeholder('General'),
                TextColumn::make('present_count')->label('Present')->badge()->color('success'),
                TextColumn::make('absent_count')->label('Absent')->badge()
                    ->color(fn (AttendanceSession $record) => $record->absent_count > 0 ? 'danger' : 'success'),
                TextColumn::make('total_count')->label('Total'),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state?->label()),
            ])
            ->defaultSort('attendance_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAttendanceSessions::route('/'),
        ];
    }
}
