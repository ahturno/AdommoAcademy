<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
class FeedbackPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-oval-left-ellipsis';
    protected static string|\UnitEnum|null $navigationGroup = 'Help';
    protected static ?int $navigationSort = 2;
    protected static ?string $navigationLabel = 'Feedback & Suggestions';
    protected static ?string $title = 'Feedback & Suggestions';
    protected static ?string $slug = 'feedback-suggestions';
    public string $submitLabel = 'Send Feedback';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        TextInput::make('subject')->label('Subject')->required()->maxLength(200),
        Textarea::make('message')->label('Your Feedback / Suggestion')->required()->rows(5),
    ]); }
    public function submit(): void {
        $data = $this->form->getState();
        DB::table('feedback_suggestions')->insert(['institute_id'=>$this->instituteId(),'user_id'=>auth()->id(),
            'subject'=>$data['subject'],'message'=>$data['message'],'status'=>'open','created_at'=>now(),'updated_at'=>now()]);
        $this->ok('Thank you! Your feedback has been saved.');
        $this->form->fill([]);
    }
}
