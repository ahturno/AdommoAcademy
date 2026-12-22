# Module: Reports — Reports

Institute-এর report: attendance %, fee due, result analysis, monthly report card snapshot। Report অন্য module-এর data পড়ে, নিজে data রাখে না (snapshot ছাড়া)।

## এই module-এ যা থাকবে

- `Models/` — Eloquent model (namespace: `App\Modules\Reports\Models`)
- `Services/` — ব্যবসায়িক logic (controller/Filament resource-এ logic নয়, এখানে)
- `Actions/` — একটা নির্দিষ্ট কাজের class (যেমন: fee receive করা)
- `Policies/` — কে কী দেখতে/বদলাতে পারবে (permission)

## প্রধান table (Phase 3 ERD অনুযায়ী, এখনো তৈরি হয়নি)

`monthly_report_cards`

## নিয়ম

1. **Tenant isolation:** প্রতিটা query-তে institute অনুযায়ী scope থাকতে হবে — এক institute অন্যের data দেখতে পারবে না। এই module-এর test-এ isolation test বাধ্যতামূলক।
2. অন্য module-এর table সরাসরি বদলানো যাবে না — দরকার হলে সেই module-এর Service/Action ডাকতে হবে।
3. নতুন feature যোগ করলে এই README আপডেট করতে হবে।

## Implemented (2026-12-22, part 2)
Student Reports Filament page (attendance %, fee due/paid, exam results per student) and Accountant Filament page (fee collected/due, ledger income/expense, salary + advance paid KPIs). Read-only over other modules' models.
