# ADOMMO ERP — কাজের নিয়ম

Multi-tenant institute ERP SaaS। Laravel 13 + Filament 5 + SQLite (local)।
পরিকল্পনা: `../docs/` (requirements, Phase 3 ERD, roadmap)। Setup: `README.md`।

## নিয়ম

1. ব্যবসায়িক code `app/Modules/<Module>/`-এ (Models, Services, Actions, Policies)।
   Controller/Filament resource পাতলা থাকবে — logic Service/Action-এ।
2. Tenant isolation বাধ্যতামূলক: প্রতিটা query institute-scoped, প্রতিটা module-এ isolation test।
3. Fee = invoice + item + payment + allocation; SMS = wallet + ledger। সরাসরি balance বদল নয়।
4. অন্য module-এর table সরাসরি বদলানো যাবে না — সেই module-এর Service/Action ব্যবহার করো।
5. নতুন feature = Pest test + সংশ্লিষ্ট module README আপডেট। `php artisan test` pass ছাড়া কাজ শেষ নয়।
6. `.env`, password, API key কখনো Git-এ নয়। Paid service/hosting মালিকের অনুমতি ছাড়া নয়।
7. Schema বদল শুধু migration দিয়ে; Phase 3 ERD (`../docs/phase-3-erd.md`) হলো table-এর উৎস।
