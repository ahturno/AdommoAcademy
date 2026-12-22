# Module: Fee — Fee ও Finance

Fee invoice/item/payment (partial payment সহ), due list, টাকার ledger।
টাকার হিসাব সবসময় invoice + allocation মডেলে — সরাসরি balance বদলানো যাবে না।

## অবস্থা (Phase 6 Core Module 2, 2026-12-21)

তৈরি: `payment_accounts, fee_categories, fee_structures, fee_invoices,
fee_invoice_items, fee_payments, payment_allocations, account_transactions`
(ERD 72–78, 84; migration 000011–000018) + `FeeService` + Filament resource
(বাংলা label: ফি খাত, ফি কাঠামো, টাকার হিসাব, ফি বিল ও বকেয়া, ফি জমা ও রসিদ,
টাকার লেজার)।

- **Monthly invoice:** `FeeService::generateMonthlyInvoices()` — enrollment-এর
  `monthly_fee_amount` override, না থাকলে fee structure (batch > class),
  `discount_percent` ছাড়। এক student-এর এক মাসে একটাই invoice; আবার
  চালালে duplicate নয়, fee নির্ধারণ না থাকলে warning।
- **Payment:** `receivePayment()` — রসিদ নম্বর (RCP-YYYY-####), সবচেয়ে পুরনো
  বকেয়া আগে শোধ (FIFO allocation), partial চলবে, ledger-এ `in` entry,
  guardian-কে রসিদ SMS queue (balance থাকলে)। মোট বকেয়ার বেশি payment নয়
  (advance নিতে আগে পরের মাসের invoice তৈরি করতে হবে)।
- **Cancel:** `cancelPayment()` — reversal ledger row, বকেয়া ফেরত; পুরনো
  row মোছা/বদলানো হয় না। **ছাড়/মওকুফ:** `applyDiscount()` / `waiveInvoice()`।
- **Due:** `dueList()`, `studentDueTotal()`, `collectionSummary()`।
- Default seed: ৫টি fee category (ভর্তি/মাসিক বেতন/পরীক্ষা/material/অন্যান্য)
  + নগদ ক্যাশ account (`ensureDefaults()`, idempotent)।

বাকি (পরে): income/expense, salary, payment_requests (online approval),
রসিদ PDF।

## নিয়ম

1. **Tenant isolation:** প্রতিটা query institute-scoped (global scope +
   composite FK); isolation test `tests/Feature/FeeSmsAttendanceTest.php`-এ।
2. অন্য module-এর table সরাসরি বদলানো যাবে না — সেই module-এর Service ডাকো
   (যেমন রসিদ SMS-এর জন্য `SmsService`)।
3. নতুন feature যোগ করলে এই README আপডেট করতে হবে।
