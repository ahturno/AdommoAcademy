<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Platform\Models\InstituteSetting;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
class IdCardDesignPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static string|\UnitEnum|null $navigationGroup = 'ID Cards';
    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'ID Card Design';
    protected static ?string $title = 'ID Card Design';
    protected static ?string $slug = 'id-card-design';
    protected function defaults(): array {
        $id = $this->instituteId();
        $saved = $id ? InstituteSetting::group($id, 'id_card') : [];
        foreach ($saved as $k => $v) if (in_array($v, ['0','1'], true)) $saved[$k] = $v === '1';
        return $saved;
    }
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([Select::make('colour')->label('Card Colour')->options(['navy'=>'Navy Blue','green'=>'Green','purple'=>'Purple','red'=>'Red']),Toggle::make('show_photo')->label('Show student photo'),Toggle::make('show_guardian_phone')->label('Show guardian phone'),Toggle::make('show_blood')->label('Show blood group'),Toggle::make('show_qr')->label('Show QR code')]); }
    public function submit(): void {
        $id = $this->instituteId(); if (! $id) { $this->fail('No institute found.'); return; }
        InstituteSetting::saveGroup($id, 'id_card', $this->form->getState());
        $this->ok('ID Card Design saved.');
    }
}
