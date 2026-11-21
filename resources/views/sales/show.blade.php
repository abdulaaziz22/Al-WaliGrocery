@extends('layouts.app')
@section('title', 'فاتورة #'.$sale->id)
@section('content')
<style>
@media print{.side,.topbar,.scrim,.noprint,.alert{display:none!important}main{margin:0;padding:0;max-width:none}body{background:#fff}.panel{border:0;padding:0}}
.inv-head{border-bottom:2px solid var(--ink);padding-bottom:1rem;margin-bottom:1rem}
</style>
@php
  $cur = config('app.currency', 'ر.س');
  $late = $sale->due_date->isPast();
  $fmt = fn ($v) => rtrim(rtrim(number_format($v, 2), '0'), '.');
@endphp
<div class="d-flex flex-wrap gap-2 mb-3 noprint">
  <button onclick="window.print()" class="btn btn-main">طباعة</button>
  <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-dark">كشف حساب العميل</a>
  <a href="{{ route('sales.create', ['customer' => $customer->id]) }}" class="btn btn-outline-secondary">فاتورة جديدة لنفس العميل</a>
</div>

<div class="panel">
  <div class="inv-head d-flex flex-wrap justify-content-between gap-3">
    <div>
      <div class="muted">فاتورة بيع آجل</div>
      <div class="h3 mb-0 num">#{{ $sale->id }}</div>
    </div>
    <div class="text-md-start">
      <div class="fw-medium fs-5">{{ $customer->name }}</div>
      @if($customer->phone)<div class="muted num" dir="ltr" style="text-align:right">{{ $customer->phone }}</div>@endif
      @if($customer->address)<div class="muted">{{ $customer->address }}</div>@endif
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="muted small">تاريخ الفاتورة</div><div class="num">{{ $sale->invoice_date->format('Y-m-d') }}</div></div>
    <div class="col-6 col-md-3"><div class="muted small">تاريخ الاستحقاق</div><div class="num {{ $late ? 'warn' : '' }}">{{ $sale->due_date->format('Y-m-d') }}</div></div>
  </div>

  <div class="table-responsive">
  <table class="table align-middle items">
    <thead><tr><th style="width:50px">#</th><th>الصنف</th><th>الكمية</th><th>السعر</th><th>الإجمالي</th></tr></thead>
    <tbody>
      @foreach($sale->items as $i => $it)
      <tr><td class="muted">{{ $i + 1 }}</td><td>{{ $it->name }}</td><td class="num">{{ $fmt($it->qty) }}</td><td class="num">{{ number_format($it->price, 2) }}</td><td class="num">{{ number_format($it->qty * $it->price, 2) }}</td></tr>
      @endforeach
    </tbody>
    <tfoot><tr class="fw-medium fs-5"><td colspan="4">إجمالي الفاتورة</td><td class="num">{{ number_format($sale->total, 2) }} {{ $cur }}</td></tr></tfoot>
  </table>
  </div>

  @if($sale->notes)<p class="mb-3"><span class="muted">ملاحظات:</span> {{ $sale->notes }}</p>@endif

  <div class="border-top pt-3 d-flex flex-wrap gap-4">
    <div><div class="muted small">رصيد العميل الحالي</div><div class="h5 mb-0 num {{ $customer->balance > 0 ? 'bad' : 'okc' }}">{{ number_format($customer->balance, 2) }} {{ $cur }}</div></div>
    @if($customer->credit_limit > 0)
    <div><div class="muted small">سقف العميل</div><div class="h5 mb-0 num">{{ number_format($customer->credit_limit, 2) }} {{ $cur }}</div></div>
    @endif
  </div>
</div>
@endsection
