<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaterialDistributionResource\Pages;
use App\Modules\Academic\Models\Batch;
use App\Modules\Admission\Models\Student;
use App\Modules\Materials\Models\Material;
use App\Modules\Materials\Models\MaterialDistribution;
use App\Support\TenantContext;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MaterialDistributionResource extends Resource
{
    protected static ?string $model = MaterialDistribution::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static string|\UnitEnum|null $navigationGroup = 'Materials';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'Material Distribution';

    protected static ?string $pluralModelLabel = 'Material Distributions';

    protected static ?string $navigationLabel = 'Material Distribution';

    private static function tenantMaterial(?int $materialId): ?Material
    {
        if (! $materialId) {
            return null;
        }

        return Material::withoutGlobalScopes()
            ->where('institute_id', TenantContext::resolveId() ?? 0)
            ->find($materialId);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('institute_id')->default(fn () => TenantContext::resolveId()),
            // Stock is decreased by the MaterialDistribution model hooks on
            // create (and returned on delete). Material/quantity are locked on
            // edit so stock can never drift from the distribution record;
            // delete and re-create to correct a wrong distribution.
            Select::make('material_id')->label('Material')->required()->searchable()->live()
                ->disabledOn('edit')
                ->options(fn () => Material::withoutGlobalScopes()
                    ->where('institute_id', TenantContext::resolveId() ?? 0)
                    ->where('status', 'active')->orderBy('name')->get()
                    ->mapWithKeys(fn (Material $material) => [
                        $material->id => $material->name.' — Stock: '.$material->stock
                            .($material->unit ? ' '.$material->unit : ''),
                    ])->all())
                ->afterStateUpdated(function ($state, Set $set) {
                    $material = self::tenantMaterial($state ? (int) $state : null);
                    if ($material) {
                        $set('unit_price', (float) $material->price);
                    }
                }),
            // Batch only narrows the student list (there is no batch column on
            // the distribution); it is not stored.
            Select::make('batch_filter')->label('Batch (to narrow the student list)')
                ->options(fn () => Batch::withoutGlobalScopes()
                    ->where('institute_id', TenantContext::resolveId() ?? 0)
                    ->orderBy('name')->pluck('name', 'id'))
                ->searchable()->live()->dehydrated(false),
            Select::make('student_id')->label('Student')->required()->searchable()
                ->options(function (Get $get) {
                    $batchId = $get('batch_filter') ? (int) $get('batch_filter') : null;

                    return Student::withoutGlobalScopes()
                        ->where('institute_id', TenantContext::resolveId() ?? 0)
                        ->when($batchId, fn ($query) => $query->whereHas('enrollments',
                            fn ($enrollment) => $enrollment->withoutGlobalScopes()
                                ->where('institute_id', TenantContext::resolveId() ?? 0)
                                ->where('batch_id', $batchId)->where('status', 'active')))
                        ->orderBy('name_en')->get(['id', 'name_en', 'student_code'])
                        ->mapWithKeys(fn (Student $student) => [
                            $student->id => $student->name_en.' ('.$student->student_code.')',
                        ])->all();
                }),
            TextInput::make('quantity')->label('Quantity')->numeric()->integer()
                ->default(1)->required()->minValue(1)->live(onBlur: true)
                ->disabledOn('edit')
                ->rule(fn (Get $get, ?MaterialDistribution $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record) {
                    $material = self::tenantMaterial($get('material_id') ? (int) $get('material_id') : null);
                    if (! $material) {
                        $fail('Select a material of this institute first.');

                        return;
                    }
                    // On edit the quantity is locked and already deducted.
                    if ($record?->exists) {
                        return;
                    }
                    if ((int) $value > $material->stock) {
                        $fail("Insufficient stock for {$material->name}: {$material->stock} available, {$value} requested.");
                    }
                }),
            TextInput::make('unit_price')->label('Unit Price (Tk)')->numeric()
                ->minValue(0)->prefix('BDT')->live(onBlur: true)
                ->helperText('Filled from the material price; change it only for a special price.'),
            Placeholder::make('total_amount')->label('Total Amount')
                ->content(fn (Get $get) => 'Tk '.number_format(
                    (float) ($get('quantity') ?? 0) * (float) ($get('unit_price') ?? 0), 0)),
            DatePicker::make('distributed_on')->label('Distribution Date')->required()->default(now()),
            Textarea::make('note')->label('Note')->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('distributed_on')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('material.name')->label('Material')->searchable()->placeholder('—'),
                TextColumn::make('student.name_en')->label('Student')->searchable()->placeholder('—')
                    ->description(fn (MaterialDistribution $record) => $record->student?->student_code),
                TextColumn::make('quantity')->label('Quantity')->numeric(),
                TextColumn::make('unit_price')->label('Unit Price')->money('BDT'),
                TextColumn::make('total_amount')->label('Total')
                    ->state(fn (MaterialDistribution $record) => (float) $record->quantity * (float) $record->unit_price)
                    ->money('BDT'),
                TextColumn::make('note')->label('Note')->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('material_id')->label('Material')
                    ->relationship('material', 'name', modifyQueryUsing: fn ($query) => $query
                        ->where('institute_id', TenantContext::resolveId() ?? 0)->orderBy('name')),
                Filter::make('distributed_on')->label('Distribution Date')
                    ->schema([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('distributed_on', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('distributed_on', '<=', $date))),
            ])
            ->defaultSort('distributed_on', 'desc')
            ->recordActions([EditAction::make()->label('Edit')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMaterialDistributions::route('/'),
            'create' => Pages\CreateMaterialDistribution::route('/create'),
            'edit' => Pages\EditMaterialDistribution::route('/{record}/edit'),
        ];
    }
}
