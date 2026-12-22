# Module: Leads

Admission lead tracking: name, phone, class interest, source, status
(new/contacted/interested/admitted/lost), follow-up date, note।

Table: `leads` (2026-12-22)। Model: `Lead`।
Test: `tests/Feature/CoachingModulesPart1Test.php` (tenant isolation সহ)।

## নিয়ম

1. **Tenant isolation:** প্রতিটা query institute-scoped (`BelongsToInstitute`)।
2. অন্য module-এর table সরাসরি বদলানো যাবে না।
3. নতুন feature যোগ করলে এই README আপডেট করতে হবে।
