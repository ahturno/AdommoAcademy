<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Platform\Models\InstituteSetting;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
class SubscriptionPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';
    protected static string|\UnitEnum|null $navigationGroup = 'Subscription';
    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'Subscription';
    protected static ?string $title = 'Subscription';
    protected static ?string $slug = 'subscription';
    public string $submitLabel = 'Request Plan / Renewal';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Placeholder::make('note')->label('Your plan')->content(function () {
            $institute = $this->institute();
            $expiry = $institute?->trial_ends_at;
            return 'Current plan: Free (self-hosted). Status: '.($institute?->status?->label() ?? 'Active')
                .($expiry ? '. Trial / expiry date: '.$expiry->format('d/m/Y').' ('.now()->diffInDays($expiry, false).' days left).' : '. No expiry date set.');
        }),
        Select::make('requested_plan')->label('Request Plan')->options([
            'free'=>'Free (self-hosted)','basic'=>'Basic','standard'=>'Standard','premium'=>'Premium']),
    ]); }
    public function submit(): void {
        $id = $this->instituteId(); if (! $id) { $this->fail('No institute found.'); return; }
        $plan = $this->form->getState()['requested_plan'] ?? null;
        if (! $plan) { $this->fail('Select a plan first.'); return; }
        InstituteSetting::saveGroup($id, 'subscription', [
            'requested_plan' => $plan,
            'requested_at' => now()->toDateTimeString(),
            'request_status' => 'pending',
        ]);
        $this->ok('Plan request saved ('.ucfirst($plan).'). It will be activated after payment confirmation.');
    }
    public function tableData(): ?array {
        $institute = $this->institute();
        $saved = $institute ? InstituteSetting::group($institute->id, 'subscription') : [];
        return ['headers'=>['Item','Value'],'rows'=>[
            ['Plan','Free (self-hosted)'],
            ['Status', $institute?->status?->label() ?? 'Active'],
            ['Trial / Expiry', $institute?->trial_ends_at?->format('d/m/Y') ?? 'No expiry set'],
            ['Requested Plan', isset($saved['requested_plan']) ? ucfirst($saved['requested_plan']) : '-'],
            ['Request Status', isset($saved['request_status']) ? ucfirst($saved['request_status']) : '-'],
            ['Requested At', $saved['requested_at'] ?? '-'],
        ]];
    }
}
