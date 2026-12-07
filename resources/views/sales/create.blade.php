@extends('layouts.app')
@section('title', ($quote ?? false) ? 'عرض سعر جديد' : 'فاتورة جديدة')
@section('content')
@php
$edit = $edit ?? null;
$quote = $quote ?? false;
$rawItems = old('items');
$editItems = $rawItems
  ? collect($rawItems)->map(fn ($it) => ['product_id' => $it['product_id'] ?? '', 'barcode' => '', 'name' => $it['name'] ?? '', 'unit' => $it['unit'] ?? 'حبة', 'unit_factor' => $it['unit_factor'] ?? 1, 'qty' => $it['qty'] ?? 1, 'price' => $it['price'] ?? '', 'amount' => $it['amount'] ?? ''])->values()
  : ($edit ? $edit->items->map(fn ($it) => ['product_id' => $it->product_id, 'barcode' => $it->barcode ?: $it->product?->barcode, 'name' => $it->name, 'unit' => $it->unit ?: 'حبة', 'unit_factor' => (float) ($it->unit_factor ?: 1), 'qty' => (float) $it->qty, 'price' => (float) $it->price, 'amount' => (float) $it->line_total])->values() : collect());
@endphp
<style>
.cell{position:relative}
.cell:focus-within{z-index:1001}
.sug{position:absolute;z-index:1000;inset-inline:0;top:calc(100% + 3px);background:#fff;border:2px solid var(--accent);border-radius:8px;box-shadow:0 10px 24px rgba(27,42,58,.2);max-height:360px;overflow:auto;min-width:280px}
.sug div{padding:.7rem .85rem;cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:1rem;font-size:1rem;line-height:1.35;border-bottom:1px solid #edf0f2}
.sug div:last-child{border-bottom:0}
.sug div small{color:var(--muted);white-space:nowrap;font-size:.82rem;text-align:left}
.sug div:hover,.sug div.on{background:#dff3f1;color:#073f3f}
.sug div.on{box-shadow:inset 4px 0 0 var(--accent)}
.sug .none{cursor:default;color:var(--muted);padding:1rem}
.sug .none{cursor:default;color:var(--muted)}
.quick-tip{background:#eef7f7;border:1px solid #cde4e4;border-radius:8px;padding:.55rem .75rem;color:#285b5b}
.quick-total{position:sticky;bottom:0;z-index:20;background:#fff;box-shadow:0 -5px 14px rgba(27,42,58,.08);margin-inline:-1rem;padding-inline:1rem}
.quick-calc{background:#fffdf0;border:1px solid #eadca2;border-radius:8px}
#items input,#items select{min-height:42px}
</style>
<h1 class="h4 mb-3">{{ $edit ? (($quote ? 'تعديل عرض سعر #' : 'تعديل فاتورة بيع #').$edit->id) : ($quote ? 'عرض سعر' : 'فاتورة بيع') }}</h1>
<div class="muted small mb-3">البائع: <b>{{ $edit?->user?->name ?? auth()->user()->name }}</b></div>
@if(request('saved'))<div class="alert alert-success d-flex flex-wrap align-items-center gap-2 py-2">تم حفظ {{ $quote ? 'عرض السعر' : 'الفاتورة' }} #{{ request('saved') }}. <a class="btn btn-sm btn-outline-success" target="_blank" href="{{ route('print.show', ['type' => $quote ? 'quotes' : 'sales', 'id' => request('saved'), 'format' => 'pdf']) }}">طباعة اختيارية</a><a class="btn btn-sm btn-outline-dark" href="{{ route($quote ? 'quotes.show' : 'sales.show', request('saved')) }}">عرض {{ $quote ? 'عرض السعر' : 'الفاتورة' }}</a></div>@endif
@unless($edit)<div class="quick-tip small mb-3">الوضع السريع: امسح الباركود ثم اضغط Enter. استخدم F2 للعودة للباركود، وCtrl+Enter لحفظ الفاتورة.</div>@endunless
<form method="post" action="{{ $edit ? route($quote ? 'quotes.update' : 'sales.update', $edit) : route($quote ? 'quotes.store' : 'sales.store') }}" class="panel" id="f">
  @csrf
  @if($edit) @method('PUT') @endif
  @if(! $quote)<div class="btn-group mb-3" role="group" aria-label="نوع الفاتورة">
    <input type="radio" class="btn-check" name="payment_type" id="pt_credit" value="credit" @checked(old('payment_type', $edit->payment_type ?? 'credit') === 'credit')>
    <label class="btn btn-outline-dark" for="pt_credit">بيع آجل</label>
    <input type="radio" class="btn-check" name="payment_type" id="pt_cash" value="cash" @checked(old('payment_type', $edit->payment_type ?? 'credit') === 'cash')>
    <label class="btn btn-outline-dark" for="pt_cash">بيع نقدي</label>
  </div>@else<input type="hidden" name="payment_type" value="credit">@endif
  <div class="row g-3">
    <div class="col-md-5"><label class="form-label" id="custLbl">العميل</label>
      @if($quote)
      <input name="customer_name" id="custName" class="form-control" placeholder="اكتب اسم العميل (اختياري)" value="{{ old('customer_name', $edit->customer_name ?? '') }}">
      <select id="cust" class="d-none"><option value=""></option></select>
      @else
      <select name="customer_id" id="cust" class="form-select" required>
        <option value="">اختر العميل</option>
        @foreach($customers as $c)
          <option value="{{ $c->id }}" data-limit="{{ $c->credit_limit }}" data-bal="{{ $c->balance - (($edit && $edit->payment_type === 'credit' && $edit->customer_id == $c->id) ? $edit->total : 0) }}" data-days="{{ $c->default_days }}" data-rule="{{ $c->due_rule }}" data-cutoff="{{ $c->cutoff_day ?: 25 }}" @selected(old('customer_id', $edit->customer_id ?? $selected) == $c->id)>{{ $c->name }}</option>
        @endforeach
      </select>
      <input name="customer_name" id="custName" class="form-control d-none" placeholder="اسم الزبون (اختياري)" value="{{ old('customer_name', $edit->customer_name ?? '') }}" disabled>
      @endif
    </div>
    <div class="col-md-3"><label class="form-label">تاريخ الفاتورة</label><input type="date" name="invoice_date" id="d1" class="form-control" value="{{ old('invoice_date', $edit ? $edit->invoice_date->toDateString() : now()->toDateString()) }}" required></div>
    @if($quote)<input type="hidden" name="due_date" id="d2" value="">@else<div class="col-md-4"><label class="form-label">تاريخ الاستحقاق</label><input type="date" name="due_date" id="d2" class="form-control" value="{{ old('due_date', $edit ? $edit->due_date->toDateString() : '') }}" required></div>@endif
  </div>
  <div id="limitInfo" class="small muted mt-2"></div>

  <table class="table align-middle mt-3 edit inv" id="items">
    <thead><tr><th style="width:150px">الباركود</th><th>الصنف (اكتب حرفاً أو كلمة للبحث)</th><th style="width:110px">الوحدة</th><th style="width:110px">الكمية</th><th style="width:130px">السعر</th><th style="width:130px">المبلغ</th><th style="width:50px"></th></tr></thead>
    <tbody></tbody>
  </table>
  <button type="button" class="btn btn-outline-dark btn-sm" id="add">إضافة بند</button>

  <div class="quick-total d-flex flex-wrap gap-2 justify-content-between align-items-center mt-4 border-top pt-3 pb-3">
    <div class="form-check d-none" id="forceBox"><input type="checkbox" name="force" value="1" class="form-check-input" id="force"><label for="force" class="form-check-label bad">تجاوز السقف لهذه الفاتورة</label></div>
    <div class="col-md-4"><label class="form-label">خصم الفاتورة</label><input type="number" step="0.01" min="0" name="discount" id="discount" class="form-control" value="{{ old('discount', $edit->discount ?? 0) }}"><div class="form-text">مبلغ الخصم بالعملة المختارة</div></div>
    <div class="ms-auto h4 mb-0 num">الإجمالي بعد الخصم: <span id="total">0</span></div>
  </div>
  <div class="quick-calc mt-3 p-3" id="quickCalc">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-2"><strong>حاسبة سريعة</strong><span class="muted small">للمعرفة فقط ولا تُسجّل كدفعة</span></div>
    <div class="row g-2 align-items-end">
      <div class="col-sm-4"><label class="form-label">المبلغ المستلم</label><input type="number" step="0.01" min="0" id="calcPaid" class="form-control" placeholder="اكتب المبلغ"></div>
      <div class="col-sm-4"><div class="muted small">المتبقي</div><div class="h5 mb-0 num bad"><span id="calcDue">0</span> {{ \App\Models\Setting::currency() }}</div></div>
      <div class="col-sm-4"><div class="muted small">الباقي للعميل</div><div class="h5 mb-0 num okc"><span id="calcChange">0</span> {{ \App\Models\Setting::currency() }}</div></div>
    </div>
  </div>
  <div class="mt-3"><label class="form-label">ملاحظات</label><input name="notes" class="form-control" value="{{ old('notes', $edit->notes ?? '') }}"></div>
  <button id="saveBtn" class="btn btn-main mt-3">{{ $edit ? 'حفظ التعديل' : ($quote ? 'حفظ عرض السعر' : 'حفظ الفاتورة') }} <span class="small opacity-75">(Ctrl+Enter)</span></button>
</form>

<template id="row">
  <tr>
    <td><input class="form-control form-control-sm bc" placeholder="امسح أو اكتب الباركود" inputmode="numeric" autocomplete="off"></td>
    <td class="cell">
      <input type="hidden" class="pid">
      <input class="form-control form-control-sm nm" placeholder="ابحث باسم الصنف أو اكتبه" autocomplete="off" required>
      <div class="sug d-none"></div>
    </td>
    <td><select class="form-select form-select-sm u"><option value="حبة" data-factor="1">حبة</option></select><input type="hidden" class="uf" value="1"></td>
    <td><input type="number" step="0.01" min="0.01" value="1" class="form-control form-control-sm q" required></td>
    <td><input type="number" step="0.01" min="0" class="form-control form-control-sm p" required></td>
    <td><input type="number" step="0.01" min="0" class="form-control form-control-sm amt" placeholder="أدخل المبلغ" required></td>
    <td><button type="button" class="btn btn-sm btn-outline-danger del" aria-label="حذف البند">×</button></td>
  </tr>
</template>

@php
$productsJs = $products->map(function ($p) {
    return ['id' => $p->id, 'name' => $p->name, 'category' => $p->category, 'unit' => $p->unit, 'price' => (float) $p->price, 'qty' => (float) $p->qty, 'barcode' => $p->barcode, 'carton_qty' => (float) ($p->carton_qty ?? 0), 'carton_price' => (float) ($p->carton_price ?? 0)];
})->values();
@endphp
<script>
const PRODUCTS = @json($productsJs);
const EDIT_ITEMS = @json($editItems);
const QUOTE = @json($quote);
const $ = s => document.querySelector(s), body = $('#items tbody'), cust = $('#cust');
const norm = s => (s || '').toString().replace(/[\u064B-\u065F\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').toLowerCase().trim();
PRODUCTS.forEach(p => p.n = norm(p.name));
let n = 0;

function search(q){
  const raw = q.trim(); if (!raw) return [];
  const w = norm(q).split(/\s+/).filter(Boolean);
  return PRODUCTS.filter(p => (p.barcode && p.barcode.includes(raw)) || w.every(x => p.n.includes(x)) || (p.category && w.every(x => norm(p.category).includes(x))))
    .sort((a, b) => ((b.barcode === raw) - (a.barcode === raw)) || (b.n.startsWith(w[0]) - a.n.startsWith(w[0])) || a.name.localeCompare(b.name, 'ar')).slice(0, 8);
}
function render(sug, list){
  sug.replaceChildren(); sug._i = -1; sug._list = list;
  if (!list.length) { const d = document.createElement('div'); d.className = 'none'; d.textContent = 'لا يوجد صنف بهذا الاسم. يمكنك كتابته كصنف جديد.'; sug.appendChild(d); }
  list.forEach((p, i) => {
    const d = document.createElement('div'); d.dataset.i = i;
    const a = document.createElement('span'); a.textContent = p.name;
    const b = document.createElement('small'); b.textContent = `${p.category ? p.category + ' · ' : ''}${p.barcode ? p.barcode + ' · ' : ''}${p.unit} · ${p.price.toLocaleString('en')} · متوفر ${p.qty.toLocaleString('en')}`;
    d.append(a, b); sug.appendChild(d);
  });
  sug.classList.remove('d-none');
}
function close(sug){ sug.classList.add('d-none'); sug._i = -1; }
function move(sug, step){
  const items = [...sug.querySelectorAll('div[data-i]')]; if (!items.length) return;
  sug._i = (sug._i + step + items.length) % items.length;
  items.forEach((e, i) => e.classList.toggle('on', i === sug._i));
  items[sug._i].scrollIntoView({ block: 'nearest' });
}
const r2 = x => Math.round(x * 100) / 100;
// الكمية × السعر = المبلغ، ومن المبلغ تُحسب الكمية (مثال: دقيق بـ 1000)
function lineFromQty(tr){ const q = +tr.querySelector('.q').value || 0, p = +tr.querySelector('.p').value || 0; if (p > 0) tr.querySelector('.amt').value = q ? r2(q * p) : ''; }
function lineFromAmt(tr){ const a = +tr.querySelector('.amt').value || 0, p = +tr.querySelector('.p').value || 0; if (p > 0) tr.querySelector('.q').value = a ? r2(a / p) : ''; }
function pick(tr, p, noFocus){
  tr.dataset.avail = p.qty; tr._product = p; tr.querySelector('.pid').value = p.id; tr.querySelector('.bc').value = p.barcode || ''; tr.querySelector('.nm').value = p.name; const u = tr.querySelector('.u'); u.replaceChildren(new Option(p.unit || 'حبة', 'حبة')); if (p.carton_qty > 0) u.add(new Option('كرتون', 'كرتون')); u.value = 'حبة'; tr.querySelector('.uf').value = 1; tr.querySelector('.p').value = p.price; lineFromQty(tr);
  close(tr.querySelector('.sug')); const q = tr.querySelector('.q'); if (!noFocus) { q.focus(); q.select(); } recalc();
}
const byBarcode = v => { v = (v || '').trim(); return v ? PRODUCTS.find(p => p.barcode && p.barcode === v) : null; };
// مسح الباركود: الصنف نفسه يزيد كميته، والجديد يُضاف في سطر ثم ينتقل المؤشر لسطر فارغ للمسح التالي
function scan(tr, hit){
  const dup = [...body.rows].find(r => r !== tr && r.querySelector('.pid').value == hit.id);
  if (dup) { const q = dup.querySelector('.q'); q.value = (+q.value || 0) + 1; lineFromQty(dup); tr.querySelector('.nm').value = ''; tr.querySelector('.bc').value = ''; close(tr.querySelector('.sug')); recalc(); }
  else pick(tr, hit, true);
  let empty = [...body.rows].find(r => !r.querySelector('.nm').value.trim());
  if (!empty) empty = addRow();
  empty.querySelector('.bc').focus();
}
function addRow(){
  const tr = $('#row').content.firstElementChild.cloneNode(true), i = n++;
  tr.querySelector('.pid').name = `items[${i}][product_id]`;
  tr.querySelector('.u').name = `items[${i}][unit]`; tr.querySelector('.uf').name = `items[${i}][unit_factor]`;
  tr.querySelector('.nm').name = `items[${i}][name]`;
  tr.querySelector('.q').name = `items[${i}][qty]`;
  tr.querySelector('.p').name = `items[${i}][price]`;
  tr.querySelector('.amt').name = `items[${i}][amount]`;
  body.appendChild(tr); return tr;
}
function focusBarcode(){ const empty = [...body.rows].find(r => !r.querySelector('.nm').value.trim()) || addRow(); const bc = empty.querySelector('.bc'); bc.focus(); bc.select(); }
function recalc(){
  let t = 0;
  body.querySelectorAll('tr').forEach(r => { t += +r.querySelector('.amt').value || 0;
    const qi = r.querySelector('.q'), av = r.dataset.avail;                       // تنبيه عندما تتجاوز الكمية المتوفر
    qi.classList.toggle('is-invalid', av !== undefined && +qi.value > +av); qi.title = av !== undefined ? 'المتوفر: ' + (+av).toLocaleString('en') : ''; });
  const discount = +$('#discount').value || 0;
  const finalTotal = Math.max(0, t - discount);
  $('#total').textContent = finalTotal.toLocaleString('en'); updateCalculator(finalTotal);
  const o = cust.selectedOptions[0], info = $('#limitInfo'), box = $('#forceBox');
  if (isCash()) { info.textContent = 'بيع نقدي: يُسجَّل في الصندوق ولا يدخل في حسابات العملاء.'; info.classList.remove('bad'); box.classList.add('d-none'); return; }
  if (!o || !o.value) { info.textContent = ''; box.classList.add('d-none'); return; }
  const lim = +o.dataset.limit, bal = +o.dataset.bal, after = bal + Math.max(0, t - discount);
  info.textContent = `الرصيد الحالي ${bal.toLocaleString('en')}` + (lim > 0 ? ` — السقف ${lim.toLocaleString('en')} — بعد الفاتورة ${after.toLocaleString('en')}` : ' — بلا سقف');
  const over = lim > 0 && after > lim;
  info.classList.toggle('bad', over); box.classList.toggle('d-none', !over);
}
function updateCalculator(total){ const paid = +$('#calcPaid').value || 0; $('#calcDue').textContent = Math.max(0, total - paid).toLocaleString('en'); $('#calcChange').textContent = Math.max(0, paid - total).toLocaleString('en'); }
const ymd = x => x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0');
const isCash = () => !QUOTE && document.getElementById('pt_cash').checked;
function setDue(){
  if (isCash()) { $('#d2').value = $('#d1').value; return; }
  const o = cust.selectedOptions[0], v = $('#d1').value; if (!o || !o.value || !v) return;
  const [y, m, dd] = v.split('-').map(Number);
  let due;
  if (o.dataset.rule === 'month_end') {
    const cut = +o.dataset.cutoff || 25;
    due = new Date(y, (m - 1) + (dd > cut ? 1 : 0) + 1, 0);          // آخر يوم في الشهر
  } else due = new Date(y, m - 1, dd + (+o.dataset.days || 0));
  $('#d2').value = ymd(due);
}

$('#add').onclick = () => { const tr = addRow(); recalc(); tr.querySelector('.bc').focus(); };
body.addEventListener('change', e => { if (e.target.classList.contains('u')) { const tr = e.target.closest('tr'), p = tr._product; const carton = e.target.value === 'كرتون'; tr.querySelector('.uf').value = carton ? p.carton_qty : 1; tr.querySelector('.p').value = carton && p.carton_price > 0 ? p.carton_price : p.price; lineFromQty(tr); recalc(); } });
body.addEventListener('input', e => {
  if (e.target.classList.contains('bc')) { e.target.classList.remove('is-invalid'); e.target.title = ''; return; }
  if (e.target.classList.contains('nm')) {
    const tr = e.target.closest('tr'), sug = tr.querySelector('.sug');
    if (tr.querySelector('.pid').value) tr.querySelector('.bc').value = ''; tr.querySelector('.pid').value = ''; delete tr.dataset.avail;                       // تغيّر النص فلم يعد مرتبطاً بصنف محدد
    e.target.value.trim() ? render(sug, search(e.target.value)) : close(sug);
  }
  if (e.target.classList.contains('amt')) lineFromAmt(e.target.closest('tr'));                       // أدخل المبلغ فتُحسب الكمية
  else if (e.target.classList.contains('q') || e.target.classList.contains('p')) lineFromQty(e.target.closest('tr'));
  recalc();
});
$('#discount').addEventListener('input', recalc);
$('#calcPaid').addEventListener('input', () => updateCalculator(Math.max(0, [...body.querySelectorAll('.amt')].reduce((s, e) => s + (+e.value || 0), 0) - (+$('#discount').value || 0))));
body.addEventListener('keydown', e => {
  if (e.key === 'F2') { e.preventDefault(); focusBarcode(); return; }
  if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); $('#f').requestSubmit(); return; }
  if (e.key === 'Enter' && e.target.classList.contains('amt')) { e.preventDefault(); focusBarcode(); return; }
  if (e.key === 'Enter' && (e.target.classList.contains('q') || e.target.classList.contains('p'))) { e.preventDefault(); e.target.closest('tr').querySelector(e.target.classList.contains('q') ? '.p' : '.amt').focus(); return; }
  if (e.target.classList.contains('bc')) {                       // خانة الباركود: Enter يجلب الصنف
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const tr = e.target.closest('tr'), v = e.target.value.trim(), hit = byBarcode(v);
    if (hit) scan(tr, hit);
    else if (v) { e.target.classList.add('is-invalid'); e.target.title = 'لا يوجد صنف بهذا الباركود'; }
    else tr.querySelector('.nm').focus();
    return;
  }
  if (!e.target.classList.contains('nm')) return;
  const tr = e.target.closest('tr'), sug = tr.querySelector('.sug'), open = !sug.classList.contains('d-none');
  if (e.key === 'Enter') { const hit = byBarcode(e.target.value); if (hit) { e.preventDefault(); scan(tr, hit); return; } }
  if (e.key === 'ArrowDown') { e.preventDefault(); if (!open && e.target.value.trim()) render(sug, search(e.target.value)); move(sug, 1); }
  else if (e.key === 'ArrowUp' && open) { e.preventDefault(); move(sug, -1); }
  else if (e.key === 'Enter' && open) { e.preventDefault(); const p = (sug._list || [])[sug._i >= 0 ? sug._i : 0]; if (p) pick(tr, p); else close(sug); }
  else if (e.key === 'Escape') close(sug);
});
body.addEventListener('change', e => {                           // عند مغادرة الخانة بعد كتابة الباركود
  if (!e.target.classList.contains('bc')) return;
  const tr = e.target.closest('tr'), v = e.target.value.trim(), hit = byBarcode(v);
  if (hit && tr.querySelector('.pid').value != hit.id) pick(tr, hit, true);
  else if (v && !hit) { e.target.classList.add('is-invalid'); e.target.title = 'لا يوجد صنف بهذا الباركود'; }
});
body.addEventListener('mousedown', e => {
  const d = e.target.closest('.sug div[data-i]'); if (!d) return;
  e.preventDefault(); const tr = d.closest('tr'); pick(tr, tr.querySelector('.sug')._list[+d.dataset.i]);
});
body.addEventListener('focusout', e => { if (e.target.classList.contains('nm')) { const s = e.target.closest('tr').querySelector('.sug'); setTimeout(() => close(s), 120); } });
body.addEventListener('click', e => { if (e.target.classList.contains('del') && body.rows.length > 1) { e.target.closest('tr').remove(); recalc(); } });
cust.onchange = () => { setDue(); recalc(); };
$('#d1').onchange = setDue;
function syncType(init){
  if (QUOTE) {
    cust.classList.add('d-none'); cust.disabled = true; cust.required = false;
    $('#custName').classList.remove('d-none'); $('#custName').disabled = false;
    $('#custLbl').textContent = 'اسم العميل (اختياري)'; $('#d2').readOnly = false; recalc(); return;
  }
  const c = isCash();
  cust.classList.toggle('d-none', c); cust.disabled = c; cust.required = !c;                     // النقدي: بدون حساب عميل/مورد
  $('#custName').classList.toggle('d-none', !c); $('#custName').disabled = !c;
  $('#custLbl').textContent = c ? 'اسم الزبون (اختياري)' : 'العميل';
  $('#d2').readOnly = c; if (!init || isCash() || !$('#d2').value) setDue(); recalc(); }
document.querySelectorAll('input[name=payment_type]').forEach(r => r.onchange = () => syncType(false));
if (EDIT_ITEMS.length) EDIT_ITEMS.forEach(it => {                // تعديل فاتورة (أو استرجاع البنود بعد خطأ تحقق)
  const tr = addRow(), product = PRODUCTS.find(p => p.id == it.product_id); if (product) pick(tr, product, true); tr.querySelector('.pid').value = it.product_id || ''; tr.querySelector('.bc').value = it.barcode || '';
  tr.querySelector('.nm').value = it.name; tr.querySelector('.q').value = it.qty; tr.querySelector('.p').value = it.price; tr.querySelector('.amt').value = it.amount;
  if (it.unit) { tr.querySelector('.u').value = it.unit; tr.querySelector('.uf').value = it.unit_factor || 1; }
}); else addRow();
if (cust.value && !$('#d2').value) setDue(); recalc(); syncType(true); if (!EDIT_ITEMS.length) setTimeout(focusBarcode, 50);
</script>
@endsection
