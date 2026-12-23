<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Platform\Models\CourseContent;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class RecordClassPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-play-circle';
    protected static string|\UnitEnum|null $navigationGroup = 'Online Course';
    protected static ?int $navigationSort = 2;
    protected static ?string $navigationLabel = 'Record Class';
    protected static ?string $title = 'Record Class';
    protected static ?string $slug = 'record-class';
    public string $submitLabel = 'Add Record Class';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        TextInput::make('title')->label('Title')->required()->maxLength(200),
        Select::make('batch_id')->label('Batch')->searchable()->options(fn () => $this->batchOptions()),
        Select::make('subject_id')->label('Subject')->searchable()->options(fn () => $this->subjectOptions()),
        TextInput::make('link')->label('Video Link (YouTube / Drive)')->url()->maxLength(500),
        FileUpload::make('file_path')->label('Or Upload Video / File')->disk('public')->directory('course-content')->maxSize(51200),
        DateTimePicker::make('scheduled_at')->label('Class Date (optional)'),
        Select::make('status')->label('Status')->options(CourseContent::STATUSES)->default('active')->required(),
        Textarea::make('description')->label('Description'),
    ]); }
    public function submit(): void {
        $data = $this->form->getState(); $id = $this->instituteId();
        if (! $id) { $this->fail('No institute found.'); return; }
        if (empty($data['link']) && empty($data['file_path'])) { $this->fail('Give a link or upload a file.'); return; }
        CourseContent::create(['institute_id'=>$id,'type'=>'recorded_class','title'=>$data['title'],
            'batch_id'=>$data['batch_id'] ?? null,'subject_id'=>$data['subject_id'] ?? null,
            'link'=>$data['link'] ?? null,'file_path'=>$data['file_path'] ?? null,
            'scheduled_at'=>$data['scheduled_at'] ?? null,'status'=>$data['status'] ?? 'active',
            'description'=>$data['description'] ?? null]);
        $this->ok('Record Class added: '.$data['title']);
        $this->form->fill([]);
    }
    public function tableData(): ?array {
        $items = CourseContent::withoutGlobalScopes()->where('type','recorded_class')
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->with(['batch'=>fn($q)=>$q->withoutGlobalScopes(),'subject'=>fn($q)=>$q->withoutGlobalScopes()])
            ->orderByDesc('scheduled_at')->orderByDesc('id')->get();
            $rows = $items->map(fn ($c) => [$c->title, $c->batch?->name ?? '-', $c->subject?->name ?? '-',
                $c->scheduled_at?->format('d/m/Y h:i A') ?? '-',
                $c->link ?? ($c->file_path ? 'File: '.$c->file_path : '-'), ucfirst($c->status)])->all();
        $ids = $items->pluck('id')->all();
        return ['headers'=>['Title','Batch','Subject','Schedule','Link / File','Status'],'rows'=>$rows,'ids'=>$ids];
    }

    public function deleteRecord(int $id): void {
        $deleted = CourseContent::withoutGlobalScopes()->where('institute_id', $this->instituteId() ?? 0)->where('type','recorded_class')->whereKey($id)->delete();
        $deleted ? $this->ok('Record deleted.') : $this->fail('Record not found.');
    }
}
