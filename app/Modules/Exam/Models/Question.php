<?php

namespace App\Modules\Exam\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Modules\Academic\Models\Batch;
use App\Modules\Academic\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Question Bank entry: MCQ (options + correct key) or written/creative. */
class Question extends Model
{
    use BelongsToInstitute, SoftDeletes;

    public const TYPES = ['mcq' => 'MCQ', 'written' => 'Written', 'creative' => 'Creative'];

    public const DIFFICULTIES = ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'];

    protected $fillable = [
        'institute_id', 'subject_id', 'batch_id', 'chapter', 'type', 'question',
        'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer',
        'marks', 'difficulty', 'status',
    ];

    protected $attributes = ['type' => 'mcq', 'marks' => 1, 'difficulty' => 'medium', 'status' => 'active'];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2'];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /** @return array<string, string> non-empty MCQ options keyed a-d */
    public function options(): array
    {
        return array_filter([
            'a' => $this->option_a, 'b' => $this->option_b,
            'c' => $this->option_c, 'd' => $this->option_d,
        ], fn ($v) => filled($v));
    }

    public function correctOptionText(): ?string
    {
        if ($this->type !== 'mcq') {
            return $this->correct_answer;
        }

        return $this->options()[strtolower((string) $this->correct_answer)] ?? $this->correct_answer;
    }
}
