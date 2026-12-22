<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;
class TutorialsPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-question-mark-circle';
    protected static string|\UnitEnum|null $navigationGroup = 'Help';
    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'Tutorials';
    protected static ?string $title = 'Tutorials';
    protected static ?string $slug = 'tutorials';
    public string $submitLabel = 'Refresh';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Placeholder::make('note')->label('How to use ADOMMO ERP')->content('Follow the steps below in order.')]); }
    public function submit(): void { $this->resultText = 'Tutorials refreshed.'; }
    public function tableData(): ?array {
        return ['headers'=>['Step','What to do'],'rows'=>[
            ['1','Academic Function: create class, subject, group and batch'],
            ['2','Admission Management: New Admission or Bulk Admission'],
            ['3','Student Attendance: Mark Attendance every day'],
            ['4','Fee Collection: generate fees, receive student fee'],
            ['5','Result Management: create exam, enter marks, publish result'],
            ['6','SMS: send bulk SMS and due reminders'],
        ]];
    }
}
