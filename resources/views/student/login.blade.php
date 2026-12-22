<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>স্টুডেন্ট লগইন — ADOMMO ERP</title><style>
body{font-family:system-ui,sans-serif;background:#0b3c6c;margin:0;display:grid;place-items:center;min-height:100vh}
.card{background:#fff;border-radius:16px;padding:32px;width:min(92vw,380px);box-shadow:0 20px 50px rgba(0,0,0,.3)}
h1{color:#0b3c6c;margin:0 0 4px;font-size:24px}.sub{color:#64748b;margin-bottom:20px}
label{display:block;font-weight:600;margin:14px 0 6px}input{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:10px;box-sizing:border-box}
button{width:100%;padding:13px;margin-top:20px;background:#1e9e6a;color:#fff;border:0;border-radius:10px;font-size:16px;font-weight:700;cursor:pointer}
.err{background:#fef2f2;color:#b91c1c;padding:10px;border-radius:8px}
</style></head><body><div class="card"><h1>🎓 স্টুডেন্ট প্যানেল</h1><div class="sub">ADOMMO ERP — নিজের ফল, হাজিরা ও ফি দেখুন</div>
@if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('student.login.submit') }}">@csrf
<label>শিক্ষার্থী কোড / ইমেইল / ফোন</label><input name="identifier" value="{{ old('identifier') }}" required autofocus>
<label>পাসওয়ার্ড</label><input type="password" name="password" required>
<button>লগইন করুন</button></form></div></body></html>
