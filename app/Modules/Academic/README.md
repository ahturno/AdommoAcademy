# Module: Academic — Academic Setup

Branch, session, class, subject, batch — institute-এর পড়াশোনার কাঠামো। অন্য সব module এই কাঠামোর উপর দাঁড়ায়।

## এই module-এ যা থাকবে

- `Models/` — Eloquent model (namespace: `App\Modules\Academic\Models`)
- `Services/` — ব্যবসায়িক logic (controller/Filament resource-এ logic নয়, এখানে)
- `Actions/` — একটা নির্দিষ্ট কাজের class (যেমন: fee receive করা)
- `Policies/` — কে কী দেখতে/বদলাতে পারবে (permission)

## প্রধান table (Phase 3 ERD অনুযায়ী)

`branches, academic_sessions, academic_classes, subjects, batches` ✅ তৈরি (Phase 6 Core Module 1, 2026-12-21)

## নিয়ম

1. **Tenant isolation:** প্রতিটা query-তে institute অনুযায়ী scope থাকতে হবে — এক institute অন্যের data দেখতে পারবে না। এই module-এর test-এ isolation test বাধ্যতামূলক।
2. অন্য module-এর table সরাসরি বদলানো যাবে না — দরকার হলে সেই module-এর Service/Action ডাকতে হবে।
3. নতুন feature যোগ করলে এই README আপডেট করতে হবে।

## যোগ হয়েছে (2026-12-22, Coaching Modules Part 1)

`academic_groups` (Create Group, optional class relation), `homework_tasks`
(homework/class_task, batch+subject, assigned/due date)। Model:
`AcademicGroup`, `HomeworkTask`। Test: `tests/Feature/CoachingModulesPart1Test.php`।
