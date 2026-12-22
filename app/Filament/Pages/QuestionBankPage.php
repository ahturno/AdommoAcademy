<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Platform\Models\CourseContent;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class QuestionBankPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-video-camera';
    protected static string|\UnitEnum|null $navigationGroup = 'Online Course';
    protected static ?int $navigationSort = 4;
    protected static ?string $navigationLabel = 'Question Bank';
    protected static ?string $title = 'Question Bank';
    protected static ?string $slug = 'question-bank';
    public string $submitLabel = 'Add Question Bank';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        TextInput::make('title')->label('Title')->required()->maxLength(200),
        Select::make('batch_id')->label('Batch')->searchable()->options(fn () => $this->batchOptions()),
        TextInput::make('link')->label('Link (Zoom / YouTube / Drive)')->maxLength(500),
        DateTimePicker::make('scheduled_at')->label('Schedule'),
        Textarea::make('description')->label('Description'),
    ]); }
    public function submit(): void {
        $data = $this->form->getState(); $id = $this->instituteId();
        if (! $id) { $this->fail('No institute found.'); return; }
        CourseContent::create(['institute_id'=>$id,'type'=>'question_bank','title'=>$data['title'],
            'batch_id'=>$data['batch_id'] ?? null,'link'=>$data['link'] ?? null,
            'scheduled_at'=>$data['scheduled_at'] ?? null,'description'=>$data['description'] ?? null]);
        $this->ok('Question Bank added: '.$data['title']);
        $this->form->fill([]);
    }
    public function tableData(): ?array {
        $rows = CourseContent::withoutGlobalScopes()->where('type','question_bank')
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->orderByDesc('id')->get()
            ->map(fn ($c) => [$c->title, $c->scheduled_at?->format('d/m/Y h:i A') ?? '-', $c->link ?? '-', $c->status])->all();
        return ['headers'=>['Title','Schedule','Link','Status'],'rows'=>$rows];
    }
}
