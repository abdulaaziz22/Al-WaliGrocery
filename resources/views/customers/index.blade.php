@extends('layouts.app')
@section('title', 'العملاء')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">العملاء</h1>
  @if(auth()->user()->hasPerm('manage_people'))<a href="{{ route('customers.create') }}" class="btn btn-main">إضافة عميل</a>@endif
</div>
<form class="mb-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="ابحث بالاسم أو الجوال"></form>
<div class="panel p-0 table-responsive">
<table class="table table-hover align-middle mb-0">
  <thead><tr><th>العميل</th><th>الجوال</th><th>السقف</th><th>الرصيد</th><th style="width:150px">الاستخدام</th><th>المتأخر</th><th></th></tr></thead>
  <tbody>
  @forelse($customers as $c)
    <tr>
      <td><a href="{{ route('customers.show', $c) }}" class="fw-medium text-decoration-none">{{ $c->name }}</a>@unless($c->active) <span class="badge text-bg-secondary">موقوف</span>@endunless</td>
      <td class="num" dir="ltr">{{ $c->phone }}</td>
      <td class="num">{{ $c->credit_limit > 0 ? number_format($c->credit_limit) : 'بلا سقف' }}</td>
      <td class="num fw-medium">{{ number_format($c->balance) }}</td>
      <td>@if($c->credit_limit > 0)<div class="meter {{ $c->usage >= 100 ? 'over' : ($c->usage >= 80 ? 'hot' : '') }}"><i style="width:{{ min(100, $c->usage) }}%"></i></div>@endif</td>
      <td class="num {{ $c->overdue > 0 ? 'bad' : 'muted' }}">{{ $c->overdue > 0 ? number_format($c->overdue) : '—' }}</td>
      <td>@if($c->overdue > 0 && $c->whatsapp_url)<a class="btn btn-sm btn-success" target="_blank" rel="noopener" href="{{ $c->whatsapp_url }}">واتساب</a>@endif</td>
    </tr>
  @empty
    <tr><td colspan="7" class="text-center muted py-4">لا يوجد عملاء بعد. أضف أول عميل للبدء.</td></tr>
  @endforelse
  </tbody>
</table>
</div>
@endsection
