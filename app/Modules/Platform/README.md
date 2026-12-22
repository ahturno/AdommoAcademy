# Module: Platform — Platform ও SaaS

Institute (tenant), subscription plan, SMS package, integration config — পুরো SaaS-এর ভিত্তি। Multi-tenant isolation-এর নিয়ম এখান থেকে শুরু।

## এই module-এ যা থাকবে

- `Models/` — Eloquent model (namespace: `App\Modules\Platform\Models`)
- `Services/` — ব্যবসায়িক logic (controller/Filament resource-এ logic নয়, এখানে)
- `Actions/` — একটা নির্দিষ্ট কাজের class (যেমন: fee receive করা)
- `Policies/` — কে কী দেখতে/বদলাতে পারবে (permission)

## প্রধান table (Phase 3 ERD অনুযায়ী)

`institutes` ✅ তৈরি (Phase 6 Core Module 1, 2026-12-21); বাকি: `institute_subscriptions, subscription_plans, sms_packages, integration_configs`

## নিয়ম

1. **Tenant isolation:** প্রতিটা query-তে institute অনুযায়ী scope থাকতে হবে — এক institute অন্যের data দেখতে পারবে না। এই module-এর test-এ isolation test বাধ্যতামূলক।
2. অন্য module-এর table সরাসরি বদলানো যাবে না — দরকার হলে সেই module-এর Service/Action ডাকতে হবে।
3. নতুন feature যোগ করলে এই README আপডেট করতে হবে।
