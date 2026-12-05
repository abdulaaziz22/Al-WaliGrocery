@extends('layouts.app')
@section('title', 'حركة '.$product->name)
@section('content')
@php $types = \App\Models\StockMovement::TYPES; $fmt = fn ($v) => rtrim(rtrim(number_format($v, 2), '0'), '.'); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 mb-0">{{ $product->name }}</h1>
    <div class="muted small">الوحدة: {{ $product->unit }} @if(auth()->user()->hasPerm('view_costs')) — الكلفة: {{ number_format($product->cost, 2) }}@endif @if($product->barcode) — الباركود: {{ $product->barcode }}@endif</div>
  </div>
  <div class="d-flex gap-2">
    @if(auth()->user()->hasPerm('manage_products'))<a href="{{ route('stock.create', ['product' => $product->id]) }}" class="btn btn-main">تسجيل حركة</a>@endif
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">البضاعة</a>
  </div>
</div>
<div class="panel mb-3">
  <div class="muted">الكمية الحالية</div>
  <div class="display-6 num {{ $product->qty < 0 ? 'bad' : '' }}"><span dir="ltr">{{ $fmt($product->qty) }}</span> <small class="fs-6 muted">{{ $product->unit }}</small></div>
  <div class="d-flex flex-wrap gap-3 mt-2">
    @foreach($types as $k => $t)
      @if(($totals[$k] ?? 0) != 0)
        <div class="small"><span class="muted">{{ $t['label'] }}:</span> <b class="num {{ $totals[$k] > 0 ? 'okc' : 'bad' }}"><span dir="ltr">{{ $totals[$k] > 0 ? '+' : '' }}{{ $fmt($totals[$k]) }}</span></b></div>
      @endif
    @endforeach
  </div>
</div>
@include('stock._table', ['showProduct' => false])
@endsection
