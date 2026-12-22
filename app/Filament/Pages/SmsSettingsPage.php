<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Platform\Models\InstituteSetting;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
class SmsSettingsPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static string|\UnitEnum|null $navigationGroup = 'SMS';
    protected static ?int $navigationSort = 21;
    protected static ?string $navigationLabel = 'SMS Settings';
    protected static ?string $title = 'SMS Settings';
    protected static ?string $slug = 'sms-settings';
    protected function defaults(): array {
        $id = $this->instituteId();
        $saved = $id ? InstituteSetting::group($id, 'sms') : [];
        foreach ($saved as $k => $v) if (in_array($v, ['0','1'], true)) $saved[$k] = $v === '1';
        return $saved;
    }
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([TextInput::make('sender_id')->label('Sender ID / Masking Name')->maxLength(30),Toggle::make('auto_admission')->label('Auto SMS on admission'),Toggle::make('auto_payment')->label('Auto SMS on fee payment'),Toggle::make('auto_absent')->label('Auto SMS when absent'),Toggle::make('auto_result')->label('Auto SMS on result publish'),Toggle::make('auto_due')->label('Auto due reminder SMS')]); }
    public function submit(): void {
        $id = $this->instituteId(); if (! $id) { $this->fail('No institute found.'); return; }
        InstituteSetting::saveGroup($id, 'sms', $this->form->getState());
        $this->ok('SMS Settings saved.');
    }
}
