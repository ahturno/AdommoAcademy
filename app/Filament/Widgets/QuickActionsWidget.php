<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\BulkSmsPage;
use App\Filament\Pages\MarkAttendancePage;
use App\Filament\Pages\NewAdmissionPage;
use App\Filament\Resources\BatchResource;
use App\Filament\Resources\ExpenseRecordResource;
use App\Filament\Resources\FeePaymentResource;
use App\Filament\Resources\IncomeRecordResource;
use App\Filament\Resources\NoticeResource;
use App\Filament\Resources\StudentResource;
use Filament\Widgets\Widget;

/** One-tap shortcuts to the everyday tasks, linked to the real pages. */
class QuickActionsWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.widgets.quick-actions';

    /** @return array<int, array{label: string, icon: string, url: string, color: string}> */
    public function getActions(): array
    {
        return [
            ['label' => 'New Admission', 'icon' => 'heroicon-o-user-plus', 'url' => NewAdmissionPage::getUrl(), 'color' => 'primary'],
            ['label' => 'Receive Student Fee', 'icon' => 'heroicon-o-banknotes', 'url' => FeePaymentResource::getUrl('create'), 'color' => 'success'],
            ['label' => 'Mark Attendance', 'icon' => 'heroicon-o-check-badge', 'url' => MarkAttendancePage::getUrl(), 'color' => 'info'],
            ['label' => 'Add Expense', 'icon' => 'heroicon-o-arrow-trending-down', 'url' => ExpenseRecordResource::getUrl('create'), 'color' => 'danger'],
            ['label' => 'Add Income', 'icon' => 'heroicon-o-arrow-trending-up', 'url' => IncomeRecordResource::getUrl('create'), 'color' => 'success'],
            ['label' => 'Send SMS', 'icon' => 'heroicon-o-paper-airplane', 'url' => BulkSmsPage::getUrl(), 'color' => 'warning'],
            ['label' => 'Create Batch', 'icon' => 'heroicon-o-users', 'url' => BatchResource::getUrl('create'), 'color' => 'primary'],
            ['label' => 'Student List', 'icon' => 'heroicon-o-academic-cap', 'url' => StudentResource::getUrl('index'), 'color' => 'info'],
            ['label' => 'Add Notice', 'icon' => 'heroicon-o-megaphone', 'url' => NoticeResource::getUrl('create'), 'color' => 'warning'],
        ];
    }
}
