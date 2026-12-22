<?php

use App\Filament\Support\DashboardBranchFilter;
use App\Filament\Widgets\FinanceReviewWidget;
use App\Filament\Widgets\QuickActionsWidget;
use App\Models\User;
use App\Modules\Academic\Models\Batch;
use App\Modules\Finance\Models\FinanceCategory;
use App\Modules\Finance\Models\FinanceRecord;
use App\Modules\Materials\Models\Material;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('shows the dashboard with quick actions, branch filter and all widgets', function () {
    Batch::factory()->create(); // institute + branch
    $user = User::factory()->create();

    $this->actingAs($user)->get('/admin')
        ->assertOk()
        ->assertSee('Quick Actions')
        ->assertSee('New Admission')
        ->assertSee('Receive Student Fee')
        ->assertSee('All Branches')
        ->assertSee('Summary')
        ->assertSee('Total Students')
        ->assertSee('Present Today')
        ->assertSee('Absent Today')
        ->assertSee('SMS Balance')
        ->assertSee('Monthly Finance')
        ->assertSee('Finance Review')
        ->assertSee('Materials Stock')
        ->assertSee('Yearly Report Overview')
        ->assertSee('Change Password');
});

it('links quick actions to real existing routes', function () {
    $urls = collect((new QuickActionsWidget)->getActions())->pluck('url');

    expect($urls)->toContain(url('/admin/new-admission'))
        ->toContain(url('/admin/fee-payments/create'))
        ->toContain(url('/admin/mark-attendance'))
        ->toContain(url('/admin/expense-records/create'))
        ->toContain(url('/admin/bulk-sms'))
        ->toContain(url('/admin/batches/create'));
});

it('treats the all-branches filter as no branch restriction', function () {
    expect(DashboardBranchFilter::branchId(null))->toBeNull()
        ->and(DashboardBranchFilter::branchId(['branch_id' => 'all']))->toBeNull()
        ->and(DashboardBranchFilter::branchId(['branch_id' => '7']))->toBe(7)
        ->and(DashboardBranchFilter::label(null))->toBe('All Branches');
});

it('reviews income and expense for a date range and highlights low material stock', function () {
    $batch = Batch::factory()->create();
    $instituteId = $batch->institute_id;

    $incomeCategory = FinanceCategory::withoutGlobalScopes()->create([
        'institute_id' => $instituteId, 'type' => 'income', 'name' => 'Other Income',
    ]);
    $expenseCategory = FinanceCategory::withoutGlobalScopes()->create([
        'institute_id' => $instituteId, 'type' => 'expense', 'name' => 'Rent',
    ]);
    FinanceRecord::withoutGlobalScopes()->create([
        'institute_id' => $instituteId, 'finance_category_id' => $incomeCategory->id,
        'type' => 'income', 'amount' => 5000, 'record_date' => today(),
    ]);
    FinanceRecord::withoutGlobalScopes()->create([
        'institute_id' => $instituteId, 'finance_category_id' => $expenseCategory->id,
        'type' => 'expense', 'amount' => 2000, 'record_date' => today(),
    ]);
    Material::withoutGlobalScopes()->create([
        'institute_id' => $instituteId, 'name' => 'Notebook', 'stock' => 2, 'unit' => 'pcs',
    ]);

    $widget = new FinanceReviewWidget;
    $widget->data = ['from_date' => today()->toDateString(), 'to_date' => today()->toDateString()];
    $totals = $widget->getTotals();

    expect($totals['income'])->toBe(5000.0)
        ->and($totals['expense'])->toBe(2000.0)
        ->and($totals['net'])->toBe(3000.0);

    $user = User::factory()->create();
    $this->actingAs($user)->get('/admin')
        ->assertOk()
        ->assertSee('Notebook')
        ->assertSee('Low Stock');
});

it('stores database notifications for the topbar bell and serves the profile page', function () {
    expect(Schema::hasTable('notifications'))->toBeTrue();

    $user = User::factory()->create();
    Notification::make()->title('Welcome')->body('Dashboard is ready.')->sendToDatabase($user);

    expect($user->notifications()->count())->toBe(1);

    $this->actingAs($user)->get('/admin/profile')->assertOk();
    $this->actingAs($user)->get('/admin/change-password')->assertOk();
});
