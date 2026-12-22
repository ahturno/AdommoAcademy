<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;
class SubscriptionPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';
    protected static string|\UnitEnum|null $navigationGroup = 'Subscription';
    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'Subscription';
    protected static ?string $title = 'Subscription';
    protected static ?string $slug = 'subscription';
    public string $submitLabel = 'Refresh';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Placeholder::make('note')->label('Your plan')->content('You are on the free self-hosted plan. Paid plans will appear here when billing is enabled.')]); }
    public function submit(): void { $this->resultText = 'Subscription info refreshed.'; }
    public function tableData(): ?array {
        $institute = $this->institute();
        return ['headers'=>['Item','Value'],'rows'=>[
            ['Institute', $institute?->name ?? '-'],['Plan','Free (self-hosted)'],['Status', $institute?->status?->label() ?? 'Active'],
        ]];
    }
}
