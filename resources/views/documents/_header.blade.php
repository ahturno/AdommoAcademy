<div style="text-align:center;border-bottom:3px solid #0EA968;padding-bottom:10px;margin-bottom:18px">
<img src="{{ \App\Support\TenantBranding::logoFilePath($institute ?? null) }}" style="height:64px">
<h1 style="margin:4px 0 2px;font-size:24px;color:#0D3F73">{{ $institute->name ?? 'ADOMMO Academy' }}</h1>
@if($institute->address)<div style="font-size:12px;color:#555">{{ $institute->address }}</div>@endif
@if($institute->phone)<div style="font-size:12px;color:#555">Phone: {{ $institute->phone }}</div>@endif
</div>
