<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Platform\Models\InstituteSetting;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
class PaymentSetupPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static string|\UnitEnum|null $navigationGroup = 'General Settings';
    protected static ?int $navigationSort = 20;
    protected static ?string $navigationLabel = 'Payment Setup';
    protected static ?string $title = 'Payment Setup';
    protected static ?string $slug = 'payment-setup';
    protected function defaults(): array {
        $id = $this->instituteId();
        $saved = $id ? InstituteSetting::group($id, 'payment') : [];
        foreach ($saved as $k => $v) if (in_array($v, ['0','1'], true)) $saved[$k] = $v === '1';
        return $saved;
    }
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([Toggle::make('bkash_enabled')->label('Enable bKash'),TextInput::make('bkash')->label('bKash Number')->maxLength(30),Toggle::make('nagad_enabled')->label('Enable Nagad'),TextInput::make('nagad')->label('Nagad Number')->maxLength(30),Toggle::make('rocket_enabled')->label('Enable Rocket'),TextInput::make('rocket')->label('Rocket Number')->maxLength(30),Toggle::make('bank_enabled')->label('Enable Bank Transfer'),TextInput::make('bank')->label('Bank Account (name / number)')->maxLength(120),Toggle::make('online_payment')->label('Enable online payment requests')]); }
    public function submit(): void {
        $id = $this->instituteId(); if (! $id) { $this->fail('No institute found.'); return; }
        InstituteSetting::saveGroup($id, 'payment', $this->form->getState());
        $this->ok('Payment Setup saved.');
    }
}
