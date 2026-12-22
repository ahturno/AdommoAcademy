# Module: Exam — Exam ও Result

Exam, question bank, marks entry, combined/mega exam merit, grade scale, report card। Result publish হলে SMS trigger।

## এই module-এ যা থাকবে

- `Models/` — Eloquent model (namespace: `App\Modules\Exam\Models`)
- `Services/` — ব্যবসায়িক logic (controller/Filament resource-এ logic নয়, এখানে)
- `Actions/` — একটা নির্দিষ্ট কাজের class (যেমন: fee receive করা)
- `Policies/` — কে কী দেখতে/বদলাতে পারবে (permission)

## প্রধান table (Phase 3 ERD অনুযায়ী, এখনো তৈরি হয়নি)

`exams, exam_papers, questions, exam_marks, combined_results, grade_scales`

## নিয়ম

1. **Tenant isolation:** প্রতিটা query-তে institute অনুযায়ী scope থাকতে হবে — এক institute অন্যের data দেখতে পারবে না। এই module-এর test-এ isolation test বাধ্যতামূলক।
2. অন্য module-এর table সরাসরি বদলানো যাবে না — দরকার হলে সেই module-এর Service/Action ডাকতে হবে।
3. নতুন feature যোগ করলে এই README আপডেট করতে হবে।

## বাস্তবায়িত (2026-12-22)
`exam_categories, exams, exam_batches, exam_papers, exam_marks` + ExamService (marks entry, grade, merit, result publish + guardian SMS queue)। Question bank/combined result পরের ধাপ।

## Implemented (2026-12-22, part 2)
`combine_results` (exam_ids JSON, optional batch) + `CombineResultService` combined merit from ExamMark totals + Filament resource with merit view page.
