<?php
namespace App\Modules\Exam\Services;
use App\Modules\Exam\Models\CombineResult;
use App\Modules\Exam\Models\Exam;
use App\Modules\Exam\Models\ExamMark;
use Illuminate\Support\Collection;

/** Combined merit across several exams: sum of ExamMark totals per student. */
class CombineResultService
{
    /**
     * @return Collection<int, array{student:mixed,total:float,full:float,exams:int,rank:int,percent:float}>
     */
    public function merit(CombineResult $combine): Collection
    {
        $examIds = array_map('intval', $combine->exam_ids ?? []);
        $exams = Exam::withoutGlobalScopes()
            ->where('institute_id', $combine->institute_id)
            ->whereIn('id', $examIds)
            ->with(['papers' => fn ($q) => $q->withoutGlobalScopes()])
            ->get();
        $paperIds = $exams->flatMap(fn (Exam $exam) => $exam->papers->pluck('id'))->all();
        $full = (float) $exams->sum(fn (Exam $exam) => $exam->papers->sum('full_marks'));
        if ($paperIds === []) {
            return collect();
        }

        $rows = ExamMark::withoutGlobalScopes()
            ->where('institute_id', $combine->institute_id)
            ->whereIn('exam_paper_id', $paperIds)
            ->when($combine->batch_id, fn ($q) => $q->where('batch_id', $combine->batch_id))
            ->with(['student' => fn ($q) => $q->withoutGlobalScopes()])
            ->get()
            ->groupBy('student_id')
            ->map(fn ($marks) => [
                'student' => $marks->first()->student,
                'total' => (float) $marks->sum('total_marks'),
                'full' => $full,
                'exams' => $exams->count(),
            ])
            ->sortByDesc('total')->values();

        $rank = 0; $prev = null;
        return $rows->map(function ($row, $i) use (&$rank, &$prev) {
            if ($prev === null || $row['total'] !== $prev) {
                $rank = $i + 1;
            }
            $prev = $row['total'];
            $row['rank'] = $rank;
            $row['percent'] = $row['full'] > 0 ? round($row['total'] / $row['full'] * 100, 2) : 0.0;
            return $row;
        });
    }
}
