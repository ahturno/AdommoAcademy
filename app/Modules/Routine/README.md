# Module: Routine — Routine ও Homework

Class routine, homework/assignment, calendar event (ছুটি, exam day)।

## এই module-এ যা থাকবে

- `Models/` — Eloquent model (namespace: `App\Modules\Routine\Models`)
- `Services/` — ব্যবসায়িক logic (controller/Filament resource-এ logic নয়, এখানে)
- `Actions/` — একটা নির্দিষ্ট কাজের class (যেমন: fee receive করা)
- `Policies/` — কে কী দেখতে/বদলাতে পারবে (permission)

## প্রধান table (Phase 3 ERD অনুযায়ী, এখনো তৈরি হয়নি)

`teacher_assignments, routine_periods, academic_calendar_events, homeworks, homework_submissions`

## নিয়ম

1. **Tenant isolation:** প্রতিটা query-তে institute অনুযায়ী scope থাকতে হবে — এক institute অন্যের data দেখতে পারবে না। এই module-এর test-এ isolation test বাধ্যতামূলক।
2. অন্য module-এর table সরাসরি বদলানো যাবে না — দরকার হলে সেই module-এর Service/Action ডাকতে হবে।
3. নতুন feature যোগ করলে এই README আপডেট করতে হবে।

## যোগ হয়েছে (2026-12-22, Coaching Modules Part 1)

`class_routines` (batch, subject, optional teacher, day_of_week, start/end
time, room)। Model: `ClassRoutine`। Test: `tests/Feature/CoachingModulesPart1Test.php`।
