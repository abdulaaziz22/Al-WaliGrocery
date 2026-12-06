@extends('layouts.app')
@section('title', 'فاتورة شراء جديدة')
@section('content')
@php
$edit = $edit ?? null;
$rawItems = old('items');
$editItems = $rawItems
  ? collect($rawItems)->map(fn ($it) => ['product_id' => $it['product_id'] ?? '', 'barcode' => '', 'name' => $it['name'] ?? '', 'qty' => $it['qty'] ?? 1, 'price' => $it['price'] ?? '', 'amount' => $it['amount'] ?? ''])->values()
  : ($edit ? $edit->items->map(fn ($it) => ['product_id' => $it->product_id, 'barcode' => $it->barcode ?: $it->product?->barcode, 'name' => $it->name, 'qty' => (float) $it->qty, 'price' => (float) $it->cost, 'amount' => (float) $it->line_total])->values() : collect());
@endphp
<style>
.cell{position:relative}
.sug{position:absolute;z-index:30;inset-inline:0;top:100%;background:#fff;border:1px solid var(--line);border-radius:6px;box-shadow:0 6px 18px rgba(27,42,58,.12);max-height:280px;overflow:auto}
.sug div{padding:.45rem .7rem;cursor:pointer;display:flex;justify-content:space-between;gap:.75rem;font-size:.92rem}
.sug div small{color:var(--muted);white-space:nowrap}
.sug div:hover,.sug div.on{background:#e6f2f2}
.sug .none{cursor:default;color:var(--muted)}
</style>
<h1 class="h4 mb-3">{{ $edit ? 'تعديل فاتورة شراء #'.$edit->id : 'فاتورة شراء' }}</h1>
<div class="muted small mb-3">المسجِّل: <b>{{ $edit?->user?->name ?? auth()->user()->name }}</b></div>
<form method="post" action="{{ $edit ? route('purchases.update', $edit) : route('purchases.store') }}" class="panel" id="f">
  @csrf
  @if($edit) @method('PUT') @endif
  <div class="btn-group mb-3" role="group" aria-label="نوع الفاتورة">
    <input type="radio" class="btn-check" name="payment_type" id="pt_credit" value="credit" @checked(old('payment_type', $edit->payment_type ?? 'credit') === 'credit')>
    <label class="btn btn-outline-dark" for="pt_credit">شراء آجل</label>
    <input type="radio" class="btn-check" name="payment_type" id="pt_cash" value="cash" @checked(old('payment_type', $edit->payment_type ?? 'credit') === 'cash')>
    <label class="btn btn-outline-dark" for="pt_cash">شراء نقدي</label>
  </div>
  <div class="row g-3">
    <div class="col-md-5"><label class="form-label" id="custLbl">المورد</label>
      <select name="supplier_id" id="cust" class="form-select" required>
        <option value="">اختر المورد</option>
        @foreach($suppliers as $c)
          <option value="{{ $c->id }}" data-limit="{{ $c->credit_limit }}" data-bal="{{ $c->balance - (($edit && $edit->payment_type === 'credit' && $edit->supplier_id == $c->id) ? $edit->total : 0) }}" data-days="{{ $c->default_days }}" @selected(old('supplier_id', $edit->supplier_id ?? $selected) == $c->id)>{{ $c->name }}</option>
        @endforeach
      </select>
      <input name="supplier_name" id="custName" class="form-control d-none" placeholder="اسم المورد (اختياري)" value="{{ old('supplier_name', $edit->supplier_name ?? '') }}" disabled></div>
    <div class="col-md-3"><label class="form-label">تاريخ الفاتورة</label><input type="date" name="invoice_date" id="d1" class="form-control" value="{{ old('invoice_date', $edit ? $edit->invoice_date->toDateString() : now()->toDateString()) }}" required></div>
    <div class="col-md-4"><label class="form-label">تاريخ الاستحقاق</label><input type="date" name="due_date" id="d2" class="form-control" value="{{ old('due_date', $edit ? $edit->due_date->toDateString() : '') }}" required></div>
  </div>
  <div id="limitInfo" class="small muted mt-2"></div>

  <table class="table align-middle mt-3 edit inv" id="items">
    <thead><tr><th style="width:150px">الباركود</th><th>الصنف (اكتب حرفاً أو كلمة للبحث)</th><th style="width:110px">الوحدة</th><th style="width:110px">الكمية</th><th style="width:130px">سعر الشراء</th><th style="width:130px">المبلغ</th><th style="width:50px"></th></tr></thead>
    <tbody></tbody>
  </table>
  <button type="button" class="btn btn-outline-dark btn-sm" id="add">إضافة بند</button>

  <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mt-4 border-top pt-3">
    <div class="form-check d-none" id="forceBox"><input type="checkbox" name="force" value="1" class="form-check-input" id="force"><label for="force" class="form-check-label bad">تجاوز السقف لهذه الفاتورة</label></div>
    <div class="ms-auto h4 mb-0 num">الإجمالي: <span id="total">0</span></div>
  </div>
  <div class="row g-3 mt-1"><div class="col-md-4"><label class="form-label">رقم فاتورة المورد (اختياري)</label><input name="ref_no" class="form-control" value="{{ old('ref_no', $edit->ref_no ?? '') }}"></div></div>
  <div class="mt-3"><label class="form-label">ملاحظات</label><input name="notes" class="form-control" value="{{ old('notes', $edit->notes ?? '') }}"></div>
  <button class="btn btn-main mt-3">{{ $edit ? 'حفظ التعديل' : 'حفظ الفاتورة' }}</button>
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
    return ['id' => $p->id, 'name' => $p->name, 'unit' => $p->unit, 'price' => (float) $p->cost, 'qty' => (float) $p->qty, 'barcode' => $p->barcode, 'carton_qty' => (float) ($p->carton_qty ?? 0)];
})->values();
@endphp
<script>
const PRODUCTS = @json($productsJs);
const EDIT_ITEMS = @json($editItems);
const $ = s => document.querySelector(s), body = $('#items tbody'), cust = $('#cust');
const norm = s => (s || '').toString().replace(/[\u064B-\u065F\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').toLowerCase().trim();
PRODUCTS.forEach(p => p.n = norm(p.name));
let n = 0;

function search(q){
  const raw = q.trim(); if (!raw) return [];
  const w = norm(q).split(/\s+/).filter(Boolean);
  return PRODUCTS.filter(p => (p.barcode && p.barcode.includes(raw)) || w.every(x => p.n.includes(x)))
    .sort((a, b) => ((b.barcode === raw) - (a.barcode === raw)) || (b.n.startsWith(w[0]) - a.n.startsWith(w[0])) || a.name.localeCompare(b.name, 'ar')).slice(0, 8);
}
function render(sug, list){
  sug.replaceChildren(); sug._i = -1; sug._list = list;
  if (!list.length) { const d = document.createElement('div'); d.className = 'none'; d.textContent = 'لا يوجد صنف بهذا الاسم. يمكنك كتابته كصنف جديد.'; sug.appendChild(d); }
  list.forEach((p, i) => {
    const d = document.createElement('div'); d.dataset.i = i;
    const a = document.createElement('span'); a.textContent = p.name;
    const b = document.createElement('small'); b.textContent = `${p.barcode ? p.barcode + ' · ' : ''}${p.unit} · ${p.price.toLocaleString('en')} · متوفر ${p.qty.toLocaleString('en')}`;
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
  tr._product = p; tr.querySelector('.pid').value = p.id; tr.querySelector('.bc').value = p.barcode || ''; tr.querySelector('.nm').value = p.name; const u = tr.querySelector('.u'); u.replaceChildren(new Option(p.unit || 'حبة', 'حبة')); if (p.carton_qty > 0) u.add(new Option('كرتون', 'كرتون')); tr.querySelector('.uf').value = 1; tr.querySelector('.p').value = p.price; lineFromQty(tr);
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
function recalc(){
  let t = 0;
  body.querySelectorAll('tr').forEach(r => { t += +r.querySelector('.amt').value || 0; });
  $('#total').textContent = t.toLocaleString('en');
  const o = cust.selectedOptions[0], info = $('#limitInfo'), box = $('#forceBox');
  if (isCash()) { info.textContent = 'شراء نقدي: يُصرف من الصندوق ولا يدخل في حسابات الموردين.'; info.classList.remove('bad'); box.classList.add('d-none'); return; }
  if (!o || !o.value) { info.textContent = ''; box.classList.add('d-none'); return; }
  const lim = +o.dataset.limit, bal = +o.dataset.bal, after = bal + t;
  info.textContent = `المستحق حالياً ${bal.toLocaleString('en')}` + (lim > 0 ? ` — السقف ${lim.toLocaleString('en')} — بعد الفاتورة ${after.toLocaleString('en')}` : ' — بلا سقف');
  const over = lim > 0 && after > lim;
  info.classList.toggle('bad', over); box.classList.toggle('d-none', !over);
}
const ymd = x => x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0');
const isCash = () => document.getElementById('pt_cash').checked;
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
body.addEventListener('change', e => { if (e.target.classList.contains('u')) { const tr = e.target.closest('tr'), p = tr._product; tr.querySelector('.uf').value = e.target.value === 'كرتون' ? p.carton_qty : 1; lineFromQty(tr); recalc(); } });
body.addEventListener('input', e => {
  if (e.target.classList.contains('bc')) { e.target.classList.remove('is-invalid'); e.target.title = ''; return; }
  if (e.target.classList.contains('nm')) {
    const tr = e.target.closest('tr'), sug = tr.querySelector('.sug');
    if (tr.querySelector('.pid').value) tr.querySelector('.bc').value = ''; tr.querySelector('.pid').value = '';                       // تغيّر النص فلم يعد مرتبطاً بصنف محدد
    e.target.value.trim() ? render(sug, search(e.target.value)) : close(sug);
  }
  if (e.target.classList.contains('amt')) lineFromAmt(e.target.closest('tr'));                       // أدخل المبلغ فتُحسب الكمية
  else if (e.target.classList.contains('q') || e.target.classList.contains('p')) lineFromQty(e.target.closest('tr'));
  recalc();
});
body.addEventListener('keydown', e => {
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
  const c = isCash();
  cust.classList.toggle('d-none', c); cust.disabled = c; cust.required = !c;                     // النقدي: بدون حساب عميل/مورد
  $('#custName').classList.toggle('d-none', !c); $('#custName').disabled = !c;
  $('#custLbl').textContent = c ? 'اسم المورد (اختياري)' : 'المورد';
  $('#d2').readOnly = c; if (!init || isCash() || !$('#d2').value) setDue(); recalc(); }
document.querySelectorAll('input[name=payment_type]').forEach(r => r.onchange = () => syncType(false));
if (EDIT_ITEMS.length) EDIT_ITEMS.forEach(it => {                // تعديل فاتورة (أو استرجاع البنود بعد خطأ تحقق)
  const tr = addRow(); tr.querySelector('.pid').value = it.product_id || ''; tr.querySelector('.bc').value = it.barcode || '';
  tr.querySelector('.nm').value = it.name; tr.querySelector('.q').value = it.qty; tr.querySelector('.p').value = it.price; tr.querySelector('.amt').value = it.amount;
}); else addRow();
if (cust.value && !$('#d2').value) setDue(); recalc(); syncType(true);
</script>
@endsection
