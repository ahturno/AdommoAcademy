# Module: Hr — HR (Teacher ও Staff)

Teacher/staff profile, salary profile, employee attendance-এর HR দিক।

## এই module-এ যা থাকবে

- `Models/` — Eloquent model (namespace: `App\Modules\Hr\Models`)
- `Services/` — ব্যবসায়িক logic (controller/Filament resource-এ logic নয়, এখানে)
- `Actions/` — একটা নির্দিষ্ট কাজের class (যেমন: fee receive করা)
- `Policies/` — কে কী দেখতে/বদলাতে পারবে (permission)

## প্রধান table (Phase 3 ERD অনুযায়ী, এখনো তৈরি হয়নি)

`teachers, staff_members, employee_salary_profiles`

## নিয়ম

1. **Tenant isolation:** প্রতিটা query-তে institute অনুযায়ী scope থাকতে হবে — এক institute অন্যের data দেখতে পারবে না। এই module-এর test-এ isolation test বাধ্যতামূলক।
2. অন্য module-এর table সরাসরি বদলানো যাবে না — দরকার হলে সেই module-এর Service/Action ডাকতে হবে।
3. নতুন feature যোগ করলে এই README আপডেট করতে হবে।

## বাস্তবায়িত (2026-12-22)
`teachers, teacher_assignments, salary_records, salary_payments` + SalaryService (assignment rate থেকে মাসিক বেতন, আংশিক/পূর্ণ পরিশোধ ledger)।

## Implemented (2026-12-22, part 2)
`staff, staff_attendance, teacher_attendance, advance_salaries` (advance person_type teacher/staff, same-institute guard in model) + Filament resources (Employee Management / Teachers Management / Salary groups).
