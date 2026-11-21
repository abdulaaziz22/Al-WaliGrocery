<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'دفتر الآجل')</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--ink:#1b2a3a;--bg:#eef1f4;--line:#d9dfe5;--accent:#0b6e6e;--bad:#b3261e;--warn:#a15c00;--ok:#2e7d32;--muted:#5d6b79}
body{font-family:'IBM Plex Sans Arabic',system-ui,sans-serif;background:var(--bg);color:var(--ink)}
.side{position:fixed;inset:0 0 0 auto;width:220px;background:var(--ink);padding:1.5rem 1rem;z-index:10}
.side .brand{color:#fff;font-weight:600;font-size:1.25rem;margin-bottom:1.5rem}
.side a{display:block;color:#c9d3dd;text-decoration:none;padding:.6rem .8rem;border-radius:6px;margin-bottom:2px}
.side a:hover,.side a.on{background:rgba(255,255,255,.1);color:#fff}
main{margin-right:220px;padding:2rem;max-width:1100px}
.panel{background:#fff;border:1px solid var(--line);border-radius:8px;padding:1.25rem}
.num{font-variant-numeric:tabular-nums;white-space:nowrap}
.btn-main{background:var(--accent);color:#fff;border:0}.btn-main:hover{background:#085858;color:#fff}
.bad{color:var(--bad)}.warn{color:var(--warn)}.okc{color:var(--ok)}.muted{color:var(--muted)}
.meter{height:6px;background:#e3e8ed;border-radius:3px;overflow:hidden;min-width:90px}
.meter i{display:block;height:100%;background:var(--accent)}
.meter.hot i{background:var(--warn)}.meter.over i{background:var(--bad)}
table th{font-weight:500;color:var(--muted);font-size:.9rem}
a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
@media(max-width:768px){.side{position:static;width:auto;display:flex;gap:.25rem;flex-wrap:wrap;padding:.75rem}.side .brand{width:100%;margin:0 0 .25rem}main{margin:0;padding:1rem}}
</style>
</head>
<body>
<nav class="side">
  <div class="brand">دفتر الآجل</div>
  <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}">الرئيسية</a>
  <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') ? 'on' : '' }}">العملاء</a>
  <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'on' : '' }}">البضاعة</a>
  <a href="{{ route('sales.create') }}" class="{{ request()->routeIs('sales.*') ? 'on' : '' }}">فاتورة جديدة</a>
  <a href="{{ route('payments.create') }}" class="{{ request()->routeIs('payments.*') ? 'on' : '' }}">تسجيل دفعة</a>
  <hr style="border-color:rgba(255,255,255,.2);margin:.6rem 0">
  <a href="{{ route('suppliers.index') }}" class="{{ request()->routeIs('suppliers.*') ? 'on' : '' }}">الموردون</a>
  <a href="{{ route('purchases.create') }}" class="{{ request()->routeIs('purchases.*') ? 'on' : '' }}">فاتورة شراء</a>
  <a href="{{ route('supplier-payments.create') }}" class="{{ request()->routeIs('supplier-payments.*') ? 'on' : '' }}">دفعة لمورد</a>
</nav>
<main>
  @if(session('ok'))<div class="alert alert-success py-2">{{ session('ok') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger py-2">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @yield('content')
</main>
</body>
</html>
