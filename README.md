# ADOMMO ERP

Institute (coaching / school) চালানোর জন্য multi-tenant ERP SaaS — Laravel + Filament দিয়ে তৈরি।
প্রথমে Adommo Academy নিজে ব্যবহার করবে, পরে অন্য institute-এর কাছে বিক্রির পরিকল্পনা।

> **এখনকার অবস্থা (2026-12-22, launch-ready):** Admission/Student/Batch, Fee Collection, Bulk SMS (log mode), Attendance, Exam/Result, Teacher/Salary, Role/Permission, Notice, Student Panel, dashboard widget — সব core module তৈরি, test 42/42 pass। Free hosting (Render) deploy ফাইল: `Dockerfile`, `render.yaml`।

## যা যা আছে

| জিনিস | Version |
|---|---|
| PHP | 8.3.6 |
| Laravel | 13.48.0 |
| Filament (admin panel) | 5.12.7 |
| Livewire | 4.4.13 |
| Pest (test) | 4.7.8 |
| Database | SQLite (local-এ; পরে MySQL/PostgreSQL-এ যাওয়া যাবে) |

## নিজের কম্পিউটারে চালানো (setup guide)

আগে লাগবে: **PHP 8.3+** আর **Composer**। তারপর এই folder-এ এসে একে একে চালাও:

```bash
# 1. Package install
composer install

# 2. Setting file তৈরি (.env না থাকলে)
cp .env.example .env

# 3. App-এর গোপন key তৈরি
php artisan key:generate

# 4. Database তৈরি (SQLite file + table)
touch database/database.sqlite
php artisan migrate

# 5. Admin user তৈরি (নিজের নাম, email, password দেবে — এটা দিয়েই panel-এ login)
php artisan make:filament-user

# 6. Server চালু
php artisan serve
```

তারপর browser-এ খোলো:

- **Admin panel:** http://localhost:8000/admin
- **Home page:** http://localhost:8000

Server বন্ধ করতে terminal-এ `Ctrl + C` চাপো।

> Root/superuser হিসেবে Composer চালালে আগে `export COMPOSER_ALLOW_SUPERUSER=1` দিতে হতে পারে।

## Test চালানো

```bash
php artisan test
```

সব test pass করা মানে ভিত্তি ঠিক আছে। নতুন feature বানালে তার test-ও লিখতে হবে — বিশেষ করে
**tenant isolation test** (এক institute যেন অন্যের data দেখতে না পারে)।

## Folder কাঠামো — module অনুযায়ী

সব ব্যবসায়িক code `app/Modules/`-এর ভিতরে, প্রতিটা module আলাদা folder-এ।
একটা module বদলালে আরেকটা ভাঙবে না — এটাই নিয়ম।

```
app/Modules/
├── Platform/    SaaS ভিত্তি — institute, subscription, SMS package
├── Academic/    Branch, session, class, subject, batch
├── Admission/   Student ভর্তি, guardian, enrollment, lead
├── Attendance/  Student ও teacher/staff উপস্থিতি
├── Routine/     Class routine, homework
├── Exam/        Exam, question bank, marks, result, merit
├── Fee/         Fee invoice/payment, income-expense, salary
├── Sms/         SMS wallet/ledger, template, notice
├── Hr/          Teacher/staff profile
└── Reports/     Attendance %, due report, report card
```

প্রতিটা module-এর ভিতরে নিজের `README.md` আছে — ওই module-এ কী থাকবে, কোন table লাগবে, নিয়ম কী।
নতুন কাজ শুরুর আগে সংশ্লিষ্ট module-এর README পড়ে নাও।

প্রতিটা module-এর ভিতরের কাঠামো একই রকম:

```
ModuleName/
├── Models/     Eloquent model
├── Services/   ব্যবসায়িক logic
├── Actions/    একটা নির্দিষ্ট কাজের class
├── Policies/   কে কী দেখতে/বদলাতে পারবে
└── README.md   module-এর বর্ণনা ও নিয়ম
```

## গুরুত্বপূর্ণ নিয়ম

1. **Tenant isolation:** প্রতিটা query institute অনুযায়ী scope করা থাকবে। এটা SaaS বিক্রির আগের শর্ত।
2. **টাকার হিসাব:** Fee = invoice + item + payment + allocation। সরাসরি balance বদলানো যাবে না।
3. **SMS হিসাব:** Wallet + ledger — প্রতিটা credit/debit-এর প্রমাণ থাকবে।
4. **গোপন জিনিস:** `.env` file কখনো Git-এ যাবে না (`.gitignore`-এ দেওয়া আছে)। Password/API key code-এ লেখা যাবে না।
5. **Documentation:** নতুন feature মানেই সংশ্লিষ্ট module README আপডেট।

## পরের ধাপ (এখনো বাকি)

- [ ] Admin user তৈরি করে panel-এ login যাচাই (নিজের password দিয়ে)
- [ ] Phase 3 ERD অনুযায়ী database table/migration (106টি domain table-এর পরিকল্পনা `../docs/phase-3-erd.md`-তে)
- [ ] Role/permission (Super Admin, Institute Admin, Accountant, Teacher, Staff, Student)
- [ ] প্রথম আসল module: Academic setup → Admission → Fee + SMS
- [ ] GitHub-এ push (account তৈরি হলে)
- [ ] Live hosting (free stack দিয়ে শুরু; paid কিছু অনুমতি ছাড়া নয়)

পরিকল্পনার বাকি document: `../docs/` folder-এ (requirements, ERD, roadmap)।


## Live deploy (free hosting — Render)

1. এই code GitHub repo-তে push করো (private repo হলেও চলবে)।
2. Render.com → New → Blueprint → repo বেছে নাও (`render.yaml` নিজে থেকে পড়বে, free plan)।
3. Environment-এ `ADMIN_EMAIL` ও `ADMIN_PASSWORD` বসাও (নিজের admin login; default password নেই)।
4. Deploy শেষে `https://<app>.onrender.com` — `/admin` প্রতিষ্ঠান login, `/student/login` স্টুডেন্ট login, `/health` health check।

> ⚠️ Free plan-এ SQLite data restart-এ মুছে যেতে পারে। স্থায়ী data-র জন্য Supabase PostgreSQL ব্যবহার করো:
> `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT=6543` (pooler), `DB_DATABASE=postgres`, `DB_USERNAME`, `DB_PASSWORD` env বসালেই migration নিজে চলবে।
> SMS এখন log mode (`SMS_DRIVER=log`) — আসল SMS পাঠাতে gateway pack + মালিকের অনুমতি লাগবে।
