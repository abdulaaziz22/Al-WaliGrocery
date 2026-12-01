@extends('layouts.app')
@section('title', 'حركة المخزون')
@section('content')
@php $types = \App\Models\StockMovement::TYPES; $fmt = fn ($v) => rtrim(rtrim(number_format($v, 2), '0'), '.'); @endphp
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">حركة المخزون</h1>
  @if(auth()->user()->hasPerm('manage_products'))<a href="{{ route('stock.create') }}" class="btn btn-main">تسجيل حركة (إرجاع / تلف)</a>@endif
</div>
<form class="panel mb-3">
  <div class="row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">الصنف</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="ابحث باسم الصنف"></div>
    <div class="col-md-3"><label class="form-label">نوع الحركة</label>
      <select name="type" class="form-select"><option value="">الكل</option>
        @foreach($types as $k => $t)<option value="{{ $k }}" @selected(request('type') == $k)>{{ $t['label'] }}</option>@endforeach
      </select></div>
    <div class="col-6 col-md-2"><label class="form-label">من</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-6 col-md-2"><label class="form-label">إلى</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-md-2"><button class="btn btn-main w-100">تصفية</button></div>
  </div>
</form>
<div class="row g-3 mb-3">
  <div class="col-4"><div class="panel"><div class="muted small">إجمالي الداخل</div><div class="h5 mb-0 num okc">+{{ $fmt($in) }}</div></div></div>
  <div class="col-4"><div class="panel"><div class="muted small">إجمالي الخارج</div><div class="h5 mb-0 num bad">-{{ $fmt($out) }}</div></div></div>
  <div class="col-4"><div class="panel"><div class="muted small">الصافي</div><div class="h5 mb-0 num"><span dir="ltr">{{ $fmt($in - $out) }}</span></div></div></div>
</div>
@include('stock._table', ['showProduct' => true])
@endsection
