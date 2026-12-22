<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
class TutorialsPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-question-mark-circle';
    protected static string|\UnitEnum|null $navigationGroup = 'Help';
    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'Tutorials';
    protected static ?string $title = 'Tutorials';
    protected static ?string $slug = 'tutorials';
    public string $submitLabel = 'Show Tutorials';
    private const STEPS = [
        ['Setup','1','General Settings: set up Branch, Payment Setup and Website Settings'],
        ['Setup','2','Academic Function: create session, class, subject, group and batch'],
        ['Admission','3','Admission Management: New Admission or Bulk Admission, then check Students List'],
        ['Attendance','4','Student Attendance: Mark Attendance every day; check Monthly Attendance List'],
        ['Fee','5','Fee Collection: set Fee Categories/Structures, Generate Monthly Fee Bills, Receive Student Fee'],
        ['Fee','6','Due List SMS: remind guardians about due fees from the SMS menu'],
        ['Exam','7','Result Management: create exam, add papers, enter marks, publish Combine Result'],
        ['Online Course','8','Online Course: add Live Class link, Record Class and Class Content for a batch'],
        ['Online Course','9','Question Bank: add MCQ/written questions by subject and chapter'],
        ['SMS','10','SMS: recharge SMS Wallet, then send Bulk SMS by batch, class or all guardians'],
        ['Salary','11','Salary: assign teacher payment, add Teacher Salary and Advance Salary, see Salary Report'],
        ['Materials','12','Materials: add material, distribute to students, check Materials Distributed Report'],
        ['ID Cards','13','ID Cards: choose ID Card Design template, then print Student ID Cards'],
        ['Reports','14','Reports: Student Reports, Payment Reports, Attendance and Result Reports'],
    ];
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Select::make('category')->label('Topic')->options(
            [''=>'All Topics'] + collect(self::STEPS)->pluck(0)->unique()->mapWithKeys(fn ($c) => [$c=>$c])->all()),
    ]); }
    public function submit(): void { $this->ok('Showing '.count($this->tableData()['rows']).' tutorial step(s).'); }
    public function tableData(): ?array {
        $category = $this->data['category'] ?? null;
        $rows = collect(self::STEPS)
            ->when($category, fn ($c) => $c->where(0, $category))
            ->map(fn ($s) => [$s[0], $s[1], $s[2]])->values()->all();
        return ['headers'=>['Topic','Step','What to do'],'rows'=>$rows];
    }
}
