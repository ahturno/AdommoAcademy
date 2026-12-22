<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Hr\Models\TeacherAttendance;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;
class PendingAttendancesPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';
    protected static string|\UnitEnum|null $navigationGroup = 'Teachers Management';
    protected static ?int $navigationSort = 6;
    protected static ?string $navigationLabel = 'Pending Attendances';
    protected static ?string $title = 'Pending Attendances';
    protected static ?string $slug = 'pending-attendances';
    public string $submitLabel = 'Approve All Pending';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Placeholder::make('note')->label('Pending teacher attendance')->content('Attendance entries waiting for approval are listed below.')]); }
    public function submit(): void {
        $count = TeacherAttendance::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->where('status','pending')->update(['status'=>'present']);
        $this->ok("{$count} pending attendance(s) approved.");
    }
    public function tableData(): ?array {
        $rows = TeacherAttendance::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->where('status','pending')->with(['teacher'=>fn($q)=>$q->withoutGlobalScopes()])->orderByDesc('date')->get()
            ->map(fn ($a) => [(string)$a->date, $a->teacher?->name ?? '-', $a->status])->all();
        return ['headers'=>['Date','Teacher','Status'],'rows'=>$rows];
    }
}
