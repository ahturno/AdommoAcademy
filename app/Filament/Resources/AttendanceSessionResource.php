<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendanceSessionResource\Pages;
use App\Modules\Attendance\Models\AttendanceSession;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** উপস্থিতির ইতিহাস — নতুন উপস্থিতি নিতে "উপস্থিতি নিন" পেজ */
class AttendanceSessionResource extends Resource
{
    protected static ?string $model = AttendanceSession::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|\UnitEnum|null $navigationGroup = 'উপস্থিতি';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'উপস্থিতি';

    protected static ?string $pluralModelLabel = 'উপস্থিতির ইতিহাস';

    protected static ?string $navigationLabel = 'উপস্থিতির ইতিহাস';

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
                TextColumn::make('attendance_date')->label('তারিখ')->date('d/m/Y')->sortable(),
                TextColumn::make('batch.name')->label('ব্যাচ')->searchable(),
                TextColumn::make('subject.name')->label('বিষয়')->placeholder('সাধারণ'),
                TextColumn::make('present_count')->label('উপস্থিত')->badge()->color('success'),
                TextColumn::make('absent_count')->label('অনুপস্থিত')->badge()
                    ->color(fn (AttendanceSession $record) => $record->absent_count > 0 ? 'danger' : 'success'),
                TextColumn::make('total_count')->label('মোট'),
                TextColumn::make('status')->label('অবস্থা')->badge()->formatStateUsing(fn ($state) => $state?->label()),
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
