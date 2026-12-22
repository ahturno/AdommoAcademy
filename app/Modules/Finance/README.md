# Module: Finance — Income & Expense

`finance_categories` + `finance_records`, দুটোতেই `type` = income|expense।
Record-এর type সবসময় category-র type অনুসরণ করে (model saving event)।
Filament: Income Categories / Income Report (New Income), Expense Categories /
Expense Report (Create Expense) — একই model, type দিয়ে filter করা resource।

Table তৈরি 2026-12-22। Model: `FinanceCategory`, `FinanceRecord`।
Test: `tests/Feature/CoachingModulesPart1Test.php` (tenant isolation সহ)।

## নিয়ম

1. **Tenant isolation:** প্রতিটা query institute-scoped (`BelongsToInstitute`)।
2. Fee collection এই module নয় — Fee module-এর invoice/payment ledger আলাদা।
3. নতুন feature যোগ করলে এই README আপডেট করতে হবে।
