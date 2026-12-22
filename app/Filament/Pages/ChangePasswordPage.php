<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;
class ChangePasswordPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-key';
    protected static string|\UnitEnum|null $navigationGroup = 'General Settings';
    protected static ?int $navigationSort = 30;
    protected static ?string $navigationLabel = 'Change Password';
    protected static ?string $title = 'Change Password';
    protected static ?string $slug = 'change-password';
    public string $submitLabel = 'Change Password';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        TextInput::make('current_password')->label('Current Password')->password()->required(),
        TextInput::make('new_password')->label('New Password')->password()->required()->minLength(8),
        TextInput::make('confirm_password')->label('Confirm New Password')->password()->required(),
    ]); }
    public function submit(): void {
        $data = $this->form->getState(); $user = auth()->user();
        if (! $user || ! Hash::check($data['current_password'] ?? '', $user->password)) { $this->fail('Current password is wrong.'); return; }
        if (($data['new_password'] ?? '') !== ($data['confirm_password'] ?? '')) { $this->fail('New password and confirm password do not match.'); return; }
        $user->update(['password' => Hash::make($data['new_password'])]);
        $this->form->fill([]);
        $this->ok('Password changed successfully.');
    }
}
