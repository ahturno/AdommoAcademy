<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Modules\Exam\Models\Question;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
class QuestionBankPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-question-mark-circle';
    protected static string|\UnitEnum|null $navigationGroup = 'Online Course';
    protected static ?int $navigationSort = 4;
    protected static ?string $navigationLabel = 'Question Bank';
    protected static ?string $title = 'Question Bank';
    protected static ?string $slug = 'question-bank';
    public string $submitLabel = 'Add Question';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Select::make('subject_id')->label('Subject')->searchable()->options(fn () => $this->subjectOptions()),
        TextInput::make('chapter')->label('Chapter')->maxLength(150),
        Select::make('batch_id')->label('Batch (optional)')->searchable()->options(fn () => $this->batchOptions()),
        Select::make('type')->label('Question Type')->options(Question::TYPES)->default('mcq')->required()->live(),
        Textarea::make('question')->label('Question')->required()->rows(3),
        TextInput::make('option_a')->label('Option A')->maxLength(500)
            ->visible(fn (Get $get) => $get('type') === 'mcq')->required(fn (Get $get) => $get('type') === 'mcq'),
        TextInput::make('option_b')->label('Option B')->maxLength(500)
            ->visible(fn (Get $get) => $get('type') === 'mcq')->required(fn (Get $get) => $get('type') === 'mcq'),
        TextInput::make('option_c')->label('Option C')->maxLength(500)
            ->visible(fn (Get $get) => $get('type') === 'mcq'),
        TextInput::make('option_d')->label('Option D')->maxLength(500)
            ->visible(fn (Get $get) => $get('type') === 'mcq'),
        Select::make('correct_option')->label('Correct Answer')
            ->options(['a'=>'Option A','b'=>'Option B','c'=>'Option C','d'=>'Option D'])
            ->visible(fn (Get $get) => $get('type') === 'mcq')->required(fn (Get $get) => $get('type') === 'mcq'),
        Textarea::make('model_answer')->label('Model Answer')
            ->visible(fn (Get $get) => $get('type') !== 'mcq'),
        TextInput::make('marks')->label('Marks')->numeric()->default(1)->minValue(0),
        Select::make('difficulty')->label('Difficulty')->options(Question::DIFFICULTIES)->default('medium'),
    ]); }
    public function submit(): void {
        $data = $this->form->getState(); $id = $this->instituteId();
        if (! $id) { $this->fail('No institute found.'); return; }
        $isMcq = ($data['type'] ?? 'mcq') === 'mcq';
        $question = Question::create([
            'institute_id' => $id,
            'subject_id' => $data['subject_id'] ?? null,
            'batch_id' => $data['batch_id'] ?? null,
            'chapter' => $data['chapter'] ?? null,
            'type' => $data['type'] ?? 'mcq',
            'question' => $data['question'],
            'option_a' => $isMcq ? ($data['option_a'] ?? null) : null,
            'option_b' => $isMcq ? ($data['option_b'] ?? null) : null,
            'option_c' => $isMcq ? ($data['option_c'] ?? null) : null,
            'option_d' => $isMcq ? ($data['option_d'] ?? null) : null,
            'correct_answer' => $isMcq ? ($data['correct_option'] ?? null) : ($data['model_answer'] ?? null),
            'marks' => $data['marks'] ?? 1,
            'difficulty' => $data['difficulty'] ?? 'medium',
        ]);
        $this->ok('Question added (#'.$question->id.').');
        $this->form->fill(['type' => 'mcq', 'marks' => 1, 'difficulty' => 'medium']);
    }
    public function tableData(): ?array {
        $items = Question::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where('institute_id',$this->instituteId()))
            ->with(['subject'=>fn($q)=>$q->withoutGlobalScopes()])
            ->orderByDesc('id')->limit(100)->get();
            $rows = $items->map(fn ($q) => [$q->subject?->name ?? '-', $q->chapter ?? '-', Question::TYPES[$q->type] ?? $q->type,
                \Illuminate\Support\Str::limit($q->question, 80),
                $q->type === 'mcq' ? strtoupper((string) $q->correct_answer).'. '.($q->correctOptionText() ?? '-') : \Illuminate\Support\Str::limit((string) $q->correct_answer, 60),
                (string) $q->marks])->all();
        $ids = $items->pluck('id')->all();
        return ['headers'=>['Subject','Chapter','Type','Question','Correct Answer','Marks'],'rows'=>$rows,'ids'=>$ids];
    }

    public function deleteRecord(int $id): void {
        $deleted = Question::withoutGlobalScopes()->where('institute_id', $this->instituteId() ?? 0)->whereKey($id)->delete();
        $deleted ? $this->ok('Record deleted.') : $this->fail('Record not found.');
    }
}
