<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Platform\Models\InstituteSetting;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
class AttendanceSettingsPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static string|\UnitEnum|null $navigationGroup = 'Student Attendance';
    protected static ?int $navigationSort = 5;
    protected static ?string $navigationLabel = 'Attendance Settings';
    protected static ?string $title = 'Attendance Settings';
    protected static ?string $slug = 'attendance-settings';
    protected function defaults(): array {
        $id = $this->instituteId();
        $saved = $id ? InstituteSetting::group($id, 'attendance') : [];
        return array_merge(['mode'=>'daily','late_cutoff'=>'','absent_sms'=>true], $saved, ['absent_sms' => ($saved['absent_sms'] ?? '1') === '1']);
    }
    public function form(Schema $schema): Schema {
        return $schema->statePath('data')->components([
            Select::make('mode')->label('Attendance Mode')->options(['daily'=>'Daily','subject_wise'=>'Subject Wise','shift_wise'=>'Shift Wise'])->required(),
            TextInput::make('late_cutoff')->label('Late Cut-off Time (e.g. 09:15)')->maxLength(10),
            Toggle::make('absent_sms')->label('Send SMS to guardian when absent'),
        ]);
    }
    public function submit(): void {
        $id = $this->instituteId(); if (! $id) { $this->fail('No institute found.'); return; }
        InstituteSetting::saveGroup($id, 'attendance', $this->form->getState());
        $this->ok('Attendance settings saved.');
    }
}
