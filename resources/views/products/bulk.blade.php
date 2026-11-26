@extends('layouts.app')
@section('title', 'إدخال سريع للبضاعة')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
  <h1 class="h4 mb-0">إدخال سريع للبضاعة</h1>
  <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm">رجوع</a>
</div>
<p class="muted small">اكتب في الجدول وانتقل بـ <b>Enter</b> (للأسفل) أو <b>Tab</b> (للجانب). أو انسخ من إكسل بالترتيب: الصنف | الوحدة | الكمية | الكلفة | الإجمالي، والصق في أول خلية. الصنف الموجود بنفس الاسم يتحدّث، وسعر البيع الفارغ يُحسب من الكلفة والهامش.</p>
<form method="post" action="{{ route('products.bulk.store') }}" class="panel">
  @csrf
  <div class="table-responsive">
    <table class="table table-sm align-middle edit" id="g">
      <thead><tr><th>الصنف</th><th style="width:110px">الوحدة</th><th style="width:100px">الكمية</th><th style="width:110px">الكلفة</th><th style="width:120px">الإجمالي</th><th style="width:120px">سعر البيع (اختياري)</th><th style="width:150px">الباركود (اختياري)</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
  <button type="button" id="more" class="btn btn-outline-dark btn-sm">إضافة 10 صفوف</button>
  <div class="row g-2 align-items-end mt-3">
    <div class="col-md-4"><label class="form-label">هامش الربح لسعر البيع الفارغ %</label><input type="number" name="margin" min="0" step="0.1" value="0" class="form-control"></div>
    <div class="col-md-3"><button class="btn btn-main w-100">حفظ البضاعة</button></div>
  </div>
</form>

<script>
const keys = ['name','unit','qty','cost','total','price','barcode'], body = document.querySelector('#g tbody');
let n = 0;
const clean = v => { const x = parseFloat((v || '').trim().replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[٬,]/g, '').replace('٫', '.')); return isNaN(x) ? '' : x; };
function addRows(k){
  for (let r = 0; r < k; r++) {
    const tr = document.createElement('tr'), i = n++;
    keys.forEach((key, c) => {
      const td = document.createElement('td'), el = document.createElement('input');
      el.className = 'form-control form-control-sm' + (c >= 2 && c <= 5 ? ' num' : ''); el.name = `rows[${i}][${key}]`; el.dataset.c = c; el.autocomplete = 'off';
      if (c >= 2 && c <= 5) { el.type = 'number'; el.step = '0.01'; el.min = '0'; }
      if (c === 1) el.placeholder = 'قطعة';
      td.appendChild(el); tr.appendChild(td);
    });
    body.appendChild(tr);
  }
}
const cell = (tr, c) => tr.cells[c].firstChild;
function recalc(tr, edited){
  const q = +cell(tr, 2).value || 0, cost = +cell(tr, 3).value || 0, tot = +cell(tr, 4).value || 0;
  if ((edited === 2 || edited === 3) && q > 0 && cost > 0) cell(tr, 4).value = Math.round(q * cost * 100) / 100;
  else if (edited === 4 && q > 0 && tot > 0) cell(tr, 3).value = Math.round(tot / q * 100) / 100;
}
body.addEventListener('input', e => { const c = +e.target.dataset.c; if (c >= 2 && c <= 4) recalc(e.target.closest('tr'), c); });
body.addEventListener('keydown', e => {
  if (e.key !== 'Enter') return;
  e.preventDefault();
  const tr = e.target.closest('tr'), c = +e.target.dataset.c;
  if (!tr.nextElementSibling) addRows(1);
  const nx = cell(tr.nextElementSibling, c); nx.focus(); nx.select();
});
body.addEventListener('paste', e => {
  const t = e.clipboardData.getData('text');
  if (!/[\t\n]/.test(t.trim())) return;
  e.preventDefault();
  const rows = [...body.rows], r0 = rows.indexOf(e.target.closest('tr')), c0 = +e.target.dataset.c;
  t.replace(/\r/g, '').split('\n').filter(l => l.trim() !== '').forEach((line, li) => {
    while (body.rows.length <= r0 + li) addRows(1);
    const tr = body.rows[r0 + li];
    line.split('\t').forEach((v, ci) => {
      const c = c0 + ci; if (c >= keys.length) return;
      cell(tr, c).value = (c >= 2 && c <= 5) ? clean(v) : v.trim();
    });
    recalc(tr, cell(tr, 3).value ? 3 : 4);
  });
});
document.querySelector('#more').onclick = () => addRows(10);
addRows(10); cell(body.rows[0], 0).focus();
</script>
@endsection
