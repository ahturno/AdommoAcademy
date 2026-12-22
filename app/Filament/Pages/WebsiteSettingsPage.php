<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Platform\Models\InstituteSetting;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
class WebsiteSettingsPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static string|\UnitEnum|null $navigationGroup = 'General Settings';
    protected static ?int $navigationSort = 22;
    protected static ?string $navigationLabel = 'Website Settings';
    protected static ?string $title = 'Website Settings';
    protected static ?string $slug = 'website-settings';
    protected function defaults(): array {
        $id = $this->instituteId();
        $saved = $id ? InstituteSetting::group($id, 'website') : [];
        foreach ($saved as $k => $v) if (in_array($v, ['0','1'], true)) $saved[$k] = $v === '1';
        return $saved;
    }
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([TextInput::make('url')->label('Website URL')->maxLength(200),TextInput::make('title')->label('Website Title')->maxLength(150),Select::make('theme')->label('Theme Colour')->options(['navy'=>'Navy Blue','green'=>'Green','purple'=>'Purple']),TextInput::make('email')->label('Contact Email')->email()->maxLength(150),TextInput::make('phone')->label('Contact Phone')->tel()->maxLength(30),TextInput::make('address')->label('Address')->maxLength(255),TextInput::make('facebook')->label('Facebook Page URL')->maxLength(255),TextInput::make('notice')->label('Website Notice / Announcement')->maxLength(255),Toggle::make('online_admission')->label('Show online admission form'),Toggle::make('show_notices')->label('Show notices on website'),Toggle::make('show_results')->label('Show results on website')]); }
    public function submit(): void {
        $id = $this->instituteId(); if (! $id) { $this->fail('No institute found.'); return; }
        InstituteSetting::saveGroup($id, 'website', $this->form->getState());
        $this->ok('Website Settings saved.');
    }
}
