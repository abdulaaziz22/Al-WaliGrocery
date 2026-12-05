@extends('layouts.app')
@section('title', 'تسجيل حركة مخزون')
@section('content')
@php
  $pj = $products->map(fn ($p) => ['name' => $p->name, 'qty' => (float) $p->qty, 'unit' => $p->unit, 'barcode' => $p->barcode])->values();
  $cur = old('type', $type ?: 'customer_return');
@endphp
<h1 class="h4 mb-1">تسجيل حركة مخزون</h1>
<p class="muted small">الشراء والبيع يُسجَّلان تلقائياً من الفواتير. هنا تسجّل الإرجاع والتلف.</p>
<form method="post" action="{{ route('stock.store') }}" class="panel">
  @csrf
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label">نوع الحركة</label>
      <select name="type" id="type" class="form-select">
        <option value="customer_return" @selected($cur == 'customer_return')>إرجاع من العميل (+)</option>
        <option value="supplier_return" @selected($cur == 'supplier_return')>إرجاع للمورد (-)</option>
        <option value="damage" @selected($cur == 'damage')>تلف أو فقدان (-)</option>
      </select></div>
    <div class="col-md-5"><label class="form-label">الصنف</label>
      <input name="product" id="prod" list="plist" class="form-control" value="{{ old('product', $prefill?->name) }}" autocomplete="off" required>
      <datalist id="plist">@foreach($products as $p)<option value="{{ $p->name }}">@if($p->barcode)<option value="{{ $p->barcode }}" label="{{ $p->name }}">@endif @endforeach</datalist>
      <div id="avail" class="form-text"></div></div>
    <div class="col-6 col-md-3"><label class="form-label">الكمية</label><input type="number" step="0.01" min="0.01" name="qty" class="form-control" value="{{ old('qty') }}" required></div>
    <div class="col-6 col-md-3"><label class="form-label">التاريخ</label><input type="date" name="moved_at" class="form-control" value="{{ old('moved_at', now()->toDateString()) }}" required></div>
    <div class="col-md-5" id="custBox"><label class="form-label">العميل (اختياري)</label>
      <select name="customer_id" class="form-select"><option value="">—</option>
        @foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-md-5 d-none" id="supBox"><label class="form-label">المورد (اختياري)</label>
      <select name="supplier_id" class="form-select"><option value="">—</option>
        @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-12"><label class="form-label">ملاحظة</label><input name="note" class="form-control" value="{{ old('note') }}" placeholder="مثال: انتهاء الصلاحية، كسر أثناء النقل…"></div>
  </div>
  <button class="btn btn-main mt-3">حفظ الحركة</button>
</form>
<script>
const PRODUCTS = @json($pj);
const $ = s => document.querySelector(s);
function sync(){
  const t = $('#type').value;
  $('#custBox').classList.toggle('d-none', t !== 'customer_return');
  $('#supBox').classList.toggle('d-none', t !== 'supplier_return');
}
function hint(){
  const v = $('#prod').value.trim(), p = PRODUCTS.find(x => x.name === v || (x.barcode && x.barcode === v));
  $('#avail').textContent = p ? `المتوفر حالياً: ${p.qty.toLocaleString('en')} ${p.unit}` : '';
}
$('#type').onchange = sync; $('#prod').oninput = hint; sync(); hint();
</script>
@endsection
