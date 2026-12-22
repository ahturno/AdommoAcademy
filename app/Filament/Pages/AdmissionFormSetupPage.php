<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Platform\Models\InstituteSetting;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
class AdmissionFormSetupPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static string|\UnitEnum|null $navigationGroup = 'General Settings';
    protected static ?int $navigationSort = 21;
    protected static ?string $navigationLabel = 'Admission Form Setup';
    protected static ?string $title = 'Admission Form Setup';
    protected static ?string $slug = 'admission-form-setup';
    protected function defaults(): array {
        $id = $this->instituteId();
        $saved = $id ? InstituteSetting::group($id, 'admission_form') : [];
        foreach ($saved as $k => $v) if (in_array($v, ['0','1'], true)) $saved[$k] = $v === '1';
        return $saved;
    }
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([Toggle::make('show_name_bn')->label('Show Bengali name'),Toggle::make('show_school')->label('Show previous school'),Toggle::make('show_dob')->label('Show date of birth'),Toggle::make('show_blood')->label('Show blood group'),Toggle::make('show_whatsapp')->label('Show WhatsApp number'),Toggle::make('show_photo')->label('Show photo upload'),Toggle::make('show_refer')->label('Show referred by')]); }
    public function submit(): void {
        $id = $this->instituteId(); if (! $id) { $this->fail('No institute found.'); return; }
        InstituteSetting::saveGroup($id, 'admission_form', $this->form->getState());
        $this->ok('Admission Form Setup saved.');
    }
}
