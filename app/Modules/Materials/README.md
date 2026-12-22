# Module: Materials

`material_categories`, `materials` (name, price, stock),
`material_distributions` (student-কে দেওয়া)। Distribution তৈরি হলে stock
কমে, delete হলে ফেরত আসে, stock-এর বেশি দেওয়া যায় না (model event,
`MaterialDistribution`)। Distribution-এ soft delete নেই — এই কারণেই।

Table তৈরি 2026-12-22। Model: `MaterialCategory`, `Material`, `MaterialDistribution`।
Test: `tests/Feature/CoachingModulesPart1Test.php` (stock decrement + isolation)।

## নিয়ম

1. **Tenant isolation:** প্রতিটা query institute-scoped (`BelongsToInstitute`)।
2. Stock সরাসরি বদল নয় — distribution দিয়েই কমবে/বাড়বে।
3. নতুন feature যোগ করলে এই README আপডেট করতে হবে।
