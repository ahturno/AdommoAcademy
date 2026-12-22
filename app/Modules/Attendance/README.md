# Module: Attendance — Attendance (উপস্থিতি)

Student উপস্থিতি batch ধরে; absent হলে guardian-কে SMS queue (Sms module দিয়ে)।

## অবস্থা (Phase 6 Core Module 2, 2026-12-21)

তৈরি: `attendance_sessions, attendance_records` (ERD 46–47; migration
000024–000025) + `AttendanceService` + Filament (**উপস্থিতি নিন** পেজ —
সবাই উপস্থিত ধরে শুধু অনুপস্থিত/দেরি টিক, উপস্থিতির ইতিহাস)।

- `markAttendance(batch, date, student_id => status)` — present/absent/
  late/leave; একই batch+date(+subject)-এ আবার ডাকলে একই session update,
  duplicate নয়। Batch-এর বাইরের student দিলে error।
- **Absent SMS:** guardian (`receives_sms`) কাছে বাংলা template queue
  (log mode), এক record-এ একবারই (`absent_sms_sent_at`)। SMS balance না
  থাকলে attendance ঠিকমতো save হয়, warning আসে; balance যোগ করে আবার
  mark করলে SMS যাবে।
- `batchRoster()`, `studentSummary()` (উপস্থিতির % — student panel/report)।

বাকি (পরে): teacher/staff attendance, routine_period link, biometric device।

## নিয়ম

1. **Tenant isolation:** প্রতিটা query institute-scoped; isolation test আছে।
2. অন্য module-এর table সরাসরি বদলানো যাবে না — SMS-এর জন্য `SmsService`।
3. নতুন feature যোগ করলে এই README আপডেট করতে হবে।
