# Module: Sms — SMS ও Communication

SMS wallet + ledger, বাংলা template, bulk SMS, message log।
Balance কেন কমল/বাড়ল — প্রতিটা হিসাব ledger-এ প্রমাণসহ থাকবে।

## অবস্থা (Phase 6 Core Module 2, 2026-12-21)

তৈরি: `sms_templates, sms_wallets, sms_campaigns, sms_messages,
sms_wallet_transactions` (ERD 99–103; migration 000019–000023) +
`SmsService` + Filament (SMS টেমপ্লেট, ওয়ালেট ও ব্যালেন্স, লেজার ও অনুমোদন,
SMS লগ, Bulk SMS ইতিহাস, **Bulk SMS পাঠান** পেজ — batch/class বেছে guardian)।

- **Wallet + ledger:** balance add প্রথমে `pending`, manual approval-এ
  `completed` + balance যোগ (`requestBalanceAdd/approveBalanceAdd/
  rejectBalanceAdd`)। SMS queue-র সময়ই credit কাটে (usage ledger,
  overdraw আটকাতে); gateway fail হলে refund ledger।
- **Template seed (বাংলা):** absent, result, fee_due, fee_receipt, welcome —
  `{{student_name}}` জাতীয় placeholder, institute বদলাতে পারবে।
- **Segment হিসাব:** বাংলা Unicode ৭০ অক্ষরে ১ credit, এরপর প্রতি ৬৭-তে ১;
  ASCII 160/153। Balance না থাকলে queue হবে না
  (`InsufficientSmsBalanceException`)।
- **Bulk:** `sendBulk()` — campaign + প্রতি প্রাপকের queued message, একই
  phone+লেখা duplicate বাদ, balance শেষ হলে বাকি skipped + warning।
- **Gateway adapter:** `Contracts/SmsGatewayInterface`; default
  `LogSmsGateway` (queue/log mode — **আসল SMS যায় না, খরচ নেই**, message
  `queued` থাকে, `provider_key='log'`)। `Gateways/BulkSmsBdGateway` জায়গা
  তৈরি কিন্তু চালু নয় — API key ছাড়া/অনুমতি ছাড়া send ডাকলে স্পষ্ট error।
  চালু করতে: `.env`-এ `SMS_DRIVER=bulksmsbd` + key/sender + adapter-এ API
  call (paid — মালিকের অনুমতি লাগবে)। `processQueued()` queue worker-এর
  ভিত্তি।

বাকি (পরে): notice module, scheduled campaign, delivery report webhook।

## নিয়ম

1. **Tenant isolation:** প্রতিটা query institute-scoped; isolation test আছে।
2. আসল SMS/paid gateway মালিকের অনুমতি ছাড়া নয়।
3. নতুন feature যোগ করলে এই README আপডেট করতে হবে।
