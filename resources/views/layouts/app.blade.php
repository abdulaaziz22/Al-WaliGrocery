<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'دفتر الآجل')</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--ink:#173c35;--ink-2:#0f2d28;--bg:#f5f3ec;--line:#dfe3da;--accent:#bf7b20;--accent-dark:#985d12;--bad:#b3261e;--warn:#a15c00;--ok:#2e7d32;--muted:#62706b;--cream:#fffdf7}
body{font-family:'IBM Plex Sans Arabic',system-ui,sans-serif;background:var(--bg);color:var(--ink);overflow-x:hidden;-webkit-text-size-adjust:100%}
.side{position:fixed;inset:0 0 0 auto;height:100vh;height:100dvh;width:220px;background:var(--ink);padding:1.5rem 1rem;z-index:10;display:flex;flex-direction:column;overflow-y:auto;-webkit-overflow-scrolling:touch;box-shadow:-8px 0 24px rgba(23,60,53,.08)}
.side .foot{margin-top:auto;padding-top:.75rem}
.side .brand{color:#fff;font-weight:600;font-size:1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.6rem}
.brand-mark{display:inline-grid;place-items:center;width:34px;height:34px;border-radius:10px;background:var(--accent);color:#fff;font-weight:700;box-shadow:0 4px 12px rgba(191,123,32,.25)}
.brand-logo{display:block;width:154px;height:auto;border-radius:9px;margin-bottom:1.5rem;box-shadow:0 5px 16px rgba(0,0,0,.16)}
.side a{display:block;color:#c9d3dd;text-decoration:none;padding:.6rem .8rem;border-radius:6px;margin-bottom:2px}
.side a:hover,.side a.on{background:rgba(255,255,255,.1);color:#fff}
main{margin-right:220px;padding:2rem;max-width:1280px}
.panel{background:#fff;border:1px solid var(--line);border-radius:8px;padding:1.25rem}
.num{font-variant-numeric:tabular-nums;white-space:nowrap}
.btn{border-radius:7px;font-weight:500;transition:background-color .15s,border-color .15s,box-shadow .15s}.btn:hover{box-shadow:0 2px 7px rgba(27,42,58,.12)}
.btn-main{background:var(--accent);color:#fff;border:1px solid var(--accent)}.btn-main:hover{background:var(--accent-dark);color:#fff;border-color:var(--accent-dark)}
.btn-outline-dark,.btn-outline-secondary,.btn-outline-success,.btn-outline-danger{border-width:1px}
.bad{color:var(--bad)}.warn{color:var(--warn)}.okc{color:var(--ok)}.muted{color:var(--muted)}
.meter{height:6px;background:#e3e8ed;border-radius:3px;overflow:hidden;min-width:90px}
.meter i{display:block;height:100%;background:var(--accent)}
.meter.hot i{background:var(--warn)}.meter.over i{background:var(--bad)}
table{border-color:var(--line)}
table th{font-weight:600;color:var(--muted);font-size:.86rem;background:#f7f9fa;white-space:nowrap}
table td,table th{padding:.75rem .7rem}
table tbody tr:hover{background:#f8fbfb}
.badge{border-radius:999px;padding:.38em .7em;font-weight:500}
.status-ok{background:#e6f4ea;color:#216b35}.status-warn{background:#fff4d6;color:#825b00}.status-bad{background:#fde8e7;color:#9b2822}.status-neutral{background:#eef1f4;color:#526170}
.alert{border:0;border-right:4px solid;border-radius:8px;box-shadow:0 2px 8px rgba(27,42,58,.05)}
.alert-success{border-right-color:var(--ok)}.alert-danger{border-right-color:var(--bad)}.alert-warning{border-right-color:var(--warn)}
a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.topbar{display:none}
.scrim{display:none}
@media(max-width:991.98px){
  .topbar{display:flex;align-items:center;gap:.75rem;position:sticky;top:0;z-index:20;background:var(--ink);color:#fff;padding:.6rem 1rem;font-weight:600}
  .topbar button{background:none;border:0;color:#fff;font-size:1.5rem;line-height:1;padding:.2rem .5rem;border-radius:6px}
  .side{transform:translateX(100%);transition:transform .2s ease;width:250px;overflow-y:auto;z-index:30;padding-bottom:5rem}
  .side.open{transform:none}
  .scrim.show{display:block;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:25}
  main{margin:0;padding:1rem}
}
@media(max-width:767.98px){
  input,select,textarea{font-size:16px!important}
  .btn{min-height:40px}
  .panel{padding:1rem}
  .d-flex.gap-2{flex-wrap:wrap}
  table.stack thead{display:none}
  table.stack,table.stack tbody,table.stack tfoot,table.stack tr{display:block;width:100%}
  table.stack tr{padding:.6rem .9rem;border-bottom:1px solid var(--line)}
  table.stack td{display:flex;justify-content:space-between;align-items:center;gap:1rem;border:0;padding:.25rem 0!important;text-align:end}
  table.stack td::before{content:attr(data-label);color:var(--muted);font-size:.85rem;flex:none;text-align:start}
  table.stack td[data-label=""]::before{content:none}
  table.stack td.mx{display:none}
  table.stack td.cell{display:block;text-align:start}
  table.stack td.cell::before{display:block;margin-bottom:.2rem}
  table.stack td .form-control{max-width:60%}
  table.stack td.cell .form-control{max-width:100%}
  /* أول خلية = عنوان البطاقة (الاسم أو التاريخ) بدون وسم */
  table.stack td:first-child{font-weight:600;font-size:1.02rem}
  table.stack td:first-child::before{content:none}
  /* بنود الفاتورة (عرض): الصنف في سطر، ثم الكمية × السعر والإجمالي */
  table.stack.items tbody tr{display:grid;grid-template-columns:auto auto 1fr;column-gap:.5rem;align-items:baseline}
  table.stack.items td{display:block;padding:0!important}
  table.stack.items td::before{content:none}
  table.stack.items tbody td:nth-child(1){display:none}
  table.stack.items tbody td:nth-child(2){grid-column:1/-1;font-weight:600;margin-bottom:.15rem}
  table.stack.items tbody td:nth-child(3){grid-column:1/-1;color:var(--muted);font-size:.8rem;margin-bottom:.15rem}
  table.stack.items tbody td:nth-child(4)::after{content:" ×";color:var(--muted)}
  table.stack.items tbody td:nth-child(6){text-align:end;font-weight:600}
  table.stack.items tfoot tr{display:flex;justify-content:space-between;align-items:center;font-size:1.1rem}
  table.stack.items tfoot td{padding:0!important;display:block}
  /* بنود الفاتورة والإدخال السريع (تعديل): شبكة من 3 أعمدة */
  table.stack.edit tbody tr{display:grid;grid-template-columns:repeat(3,1fr);gap:.6rem;padding:.8rem .9rem}
  table.stack.edit td{display:block;padding:0!important;text-align:start;font-weight:400;font-size:inherit}
  table.stack.edit td::before{display:block;content:attr(data-label);margin-bottom:.15rem;font-size:.8rem;color:var(--muted)}
  table.stack.edit td:first-child{grid-column:1/-1}
  table.stack.edit td .form-control{max-width:100%;width:100%}
  table.stack.edit td.sub{align-self:end;font-weight:600;padding-bottom:.35rem!important}
  table.stack.edit.inv td:last-child{grid-column:1/-1}
  table.stack.edit.inv td:last-child::before{content:none}
  table.stack.edit.inv td.cell{grid-column:1/-1}
}
</style>
</head>
<body>
@php $brand = \App\Models\Setting::store(); @endphp
<header class="topbar"><button type="button" id="menuBtn" aria-label="القائمة" aria-expanded="false">&#9776;</button><img src="{{ asset('images/alwali-logo-green.png') }}" alt="{{ $brand['name'] }}" style="width:78px;height:auto;border-radius:7px"><span>{{ $brand['name'] }}</span>
  <span style="margin-inline-start:auto;font-size:.85rem;font-weight:400;opacity:.85">{{ auth()->user()->name }}</span>
  <form method="post" action="{{ route('logout') }}" class="m-0">@csrf
    <button type="submit" style="font-size:.85rem;border:1px solid rgba(255,255,255,.4);padding:.25rem .6rem">خروج</button>
  </form>
</header>
<div class="scrim" id="scrim"></div>
<nav class="side" id="side">
  @php $u = auth()->user(); @endphp
  <img class="brand-logo" src="{{ asset('images/alwali-logo-green.png') }}" alt="{{ $brand['name'] }}">
  <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}">الرئيسية</a>
  <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') ? 'on' : '' }}">العملاء</a>
  <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'on' : '' }}">البضاعة</a>
  <a href="{{ route('stock.index') }}" class="{{ request()->routeIs('stock.*') ? 'on' : '' }}">حركة المخزون</a>
  @if($u->hasPerm('cashbox'))<a href="{{ route('cashbox.index') }}" class="{{ request()->routeIs('cashbox.*') ? 'on' : '' }}">الصندوق</a>@endif
  <a href="{{ route('invoices.index') }}" class="{{ request()->routeIs('invoices.*') ? 'on' : '' }}">الفواتير</a>
  @if(auth()->user()->hasPerm('sales'))<a href="{{ route('bank-transfers.index') }}" class="{{ request()->routeIs('bank-transfers.*') ? 'on' : '' }}">حوالات البنك</a>@endif
  @if($u->hasPerm('sales'))
    <a href="{{ route('sales.create') }}" class="{{ request()->routeIs('sales.*') ? 'on' : '' }}">فاتورة جديدة</a>
    <a href="{{ route('quotes.create') }}" class="{{ request()->routeIs('quotes.*') ? 'on' : '' }}">عرض سعر</a>
    <a href="{{ route('payments.create') }}" class="{{ request()->routeIs('payments.*') ? 'on' : '' }}">تسجيل دفعة</a>
  @endif
  @if($u->hasPerm('purchases'))
    <hr style="border-color:rgba(255,255,255,.2);margin:.6rem 0">
    <a href="{{ route('suppliers.index') }}" class="{{ request()->routeIs('suppliers.*') ? 'on' : '' }}">الموردون</a>
    <a href="{{ route('purchases.create') }}" class="{{ request()->routeIs('purchases.*') ? 'on' : '' }}">فاتورة شراء</a>
    <a href="{{ route('supplier-payments.create') }}" class="{{ request()->routeIs('supplier-payments.*') ? 'on' : '' }}">دفعة لمورد</a>
  @endif
  @if($u->hasPerm('backups') || $u->is_admin)
    <hr style="border-color:rgba(255,255,255,.2);margin:.6rem 0">
    @if($u->hasPerm('backups'))<a href="{{ route('backups.index') }}" class="{{ request()->routeIs('backups.*') ? 'on' : '' }}">النسخ الاحتياطي</a>@endif
    @if($u->is_admin)
      <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'on' : '' }}">المستخدمون</a>
      <a href="{{ route('settings.edit') }}" class="{{ request()->routeIs('settings.*') ? 'on' : '' }}">بيانات المتجر</a>
    @endif
  @endif
  <div class="foot">
    <hr style="border-color:rgba(255,255,255,.2);margin:.6rem 0">
    <form method="post" action="{{ route('logout') }}">@csrf
      <button class="btn btn-sm w-100 text-start" style="background:rgba(255,255,255,.1);color:#fff">تسجيل الخروج<br><small style="opacity:.7">{{ $u->name }}</small></button>
    </form>
  </div>
</nav>
<main>
  @if(session('ok'))<div class="alert alert-success py-2" role="status"><span aria-hidden="true">✓</span> {{ session('ok') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger py-2" role="alert"><strong>تعذّر الحفظ:</strong>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @yield('content')
</main>
<script>
(() => {
  const side = document.getElementById('side'), scrim = document.getElementById('scrim'), btn = document.getElementById('menuBtn');
  const set = o => { side.classList.toggle('open', o); scrim.classList.toggle('show', o); btn.setAttribute('aria-expanded', o); };
  btn.onclick = () => set(!side.classList.contains('open'));
  scrim.onclick = () => set(false);
  side.addEventListener('click', e => { if (e.target.closest('a')) set(false); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') set(false); });

  // تحويل الجداول إلى بطاقات على الجوال: نكتب اسم العمود على كل خلية
  function label(t){
    const heads = [...t.querySelectorAll('thead th')].map(h => h.textContent.trim());
    t.querySelectorAll('tbody tr, tfoot tr').forEach(tr => {
      let i = 0;
      [...tr.cells].forEach(td => {
        const span = td.colSpan || 1;
        td.dataset.label = span > 1 ? '' : (heads[i] || ''); i += span;
        td.classList.toggle('mx', !td.textContent.trim() && !td.querySelector('input,select,button,a,form,textarea'));
      });
    });
  }
  document.querySelectorAll('main table').forEach(t => {
    t.classList.add('stack'); label(t);
    new MutationObserver(() => label(t)).observe(t, { childList: true, subtree: true });
  });
})();
</script>
</body>
</html>
