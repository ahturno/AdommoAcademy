<?php

namespace App\Filament\Pages;

use App\Filament\Support\BaseFormPage;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

/**
 * Institute profile for the current tenant only — there is no institute
 * switcher; the record edited is always the logged-in user's institute.
 * Saves to the institutes table (used on receipts, ID cards and reports).
 */
class InstituteProfilePage extends BaseFormPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

    protected static string|\UnitEnum|null $navigationGroup = 'General Settings';

    protected static ?int $navigationSort = 21;

    protected static ?string $navigationLabel = 'Institute Profile';

    protected static ?string $title = 'Institute Profile';

    protected static ?string $slug = 'institute-profile';

    public string $submitLabel = 'Save Institute Profile';

    /** Fields this page may write to the institutes table. */
    private const FIELDS = [
        'name', 'legal_name', 'email', 'phone', 'address', 'website', 'eiin',
        'established_year', 'principal_name', 'motto', 'primary_color',
        'secondary_color', 'logo_path',
    ];

    protected function defaults(): array
    {
        $institute = $this->institute();
        if (! $institute) {
            return [];
        }

        return collect(self::FIELDS)
            ->mapWithKeys(fn (string $field) => [$field => $institute->{$field}])
            ->all();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            TextInput::make('name')->label('Institute Name')->required()->maxLength(150),
            TextInput::make('legal_name')->label('Legal Name')->maxLength(200)
                ->helperText('Full registered name, if different from the display name.'),
            TextInput::make('principal_name')->label('Principal / Director Name')->maxLength(150),
            TextInput::make('motto')->label('Motto / Slogan')->maxLength(200),
            TextInput::make('eiin')->label('EIIN')->maxLength(20)
                ->helperText('Educational Institution Identification Number, if any.'),
            TextInput::make('established_year')->label('Established Year')->numeric()
                ->integer()->minValue(1800)->maxValue((int) now()->format('Y')),
            TextInput::make('email')->label('Email')->email()->maxLength(150),
            TextInput::make('phone')->label('Phone')->tel()->maxLength(30),
            TextInput::make('website')->label('Website')->url()->maxLength(200)
                ->placeholder('https://example.com'),
            Textarea::make('address')->label('Address')->rows(2),
            ColorPicker::make('primary_color')->label('Primary Colour'),
            ColorPicker::make('secondary_color')->label('Secondary Colour'),
            FileUpload::make('logo_path')->label('Logo')->image()
                ->disk('public')->directory('institute-logos')->maxSize(2048),
        ]);
    }

    public function submit(): void
    {
        $institute = $this->institute();
        if (! $institute) {
            $this->fail('No institute found.');

            return;
        }

        $data = collect($this->form->getState())
            ->only(self::FIELDS)
            ->map(fn ($value) => $value === '' ? null : $value)
            ->all();
        if (isset($data['established_year'])) {
            $data['established_year'] = (int) $data['established_year'];
        }

        $institute->update($data);
        $this->ok('Institute Profile saved.');
    }
}
