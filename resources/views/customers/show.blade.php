@extends('layouts.app')
@section('title', $customer->name)
@section('content')
@php $cur = \App\Models\Setting::currency(); $u = $customer->usage; $bal = $customer->balance; @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 mb-0">{{ $customer->name }} @unless($customer->active)<span class="badge text-bg-secondary">موقوف</span>@endunless</h1>
    <div class="muted" dir="ltr" style="text-align:right">{{ $customer->phone }}</div>
    <div class="muted small">الاستحقاق: {{ ($customer->due_rule ?? 'month_end') === 'days' ? $customer->default_days.' يوم من تاريخ الفاتورة' : 'نهاية الشهر (الفواتير بعد يوم '.($customer->cutoff_day ?: 25).' تُرحَّل لنهاية الشهر التالي)' }}</div>
  </div>
  <div class="d-flex gap-2">
    @if(auth()->user()->hasPerm('sales'))
      <a href="{{ route('sales.create', ['customer' => $customer->id]) }}" class="btn btn-main">فاتورة جديدة</a>
      <a href="{{ route('payments.create', ['customer' => $customer->id]) }}" class="btn btn-outline-dark">تسجيل دفعة</a>
    @endif
    <a href="{{ route('statements.show', ['type' => 'customers', 'id' => $customer->id]) }}" class="btn btn-outline-dark">كشف حساب بمدة</a>
    @if(auth()->user()->hasPerm('manage_people'))
      <a href="{{ route('customers.edit', $customer) }}" class="btn btn-outline-secondary">تعديل</a>
    @endif
  </div>
</div>
<div class="panel mb-3">
  <div class="row g-3 align-items-center">
    <div class="col-md-4"><div class="muted">الرصيد المستحق</div><div class="h3 mb-0 num {{ $bal > 0 ? 'bad' : 'okc' }}">{{ number_format($bal) }} <small class="fs-6 muted">{{ $cur }}</small></div></div>
    <div class="col-md-4"><div class="muted">المتأخر</div><div class="h5 mb-0 num {{ $customer->overdue > 0 ? 'bad' : 'muted' }}">{{ number_format($customer->overdue) }}</div></div>
    @if($customer->overdue > 0 && $customer->whatsapp_url)<div class="col-md-4"><div class="muted">تذكير السداد</div><a class="btn btn-success btn-sm mt-1" target="_blank" rel="noopener" href="{{ $customer->whatsapp_url }}">واتساب</a></div>@endif
    <div class="col-md-4">
      @if($customer->credit_limit > 0)
        <div class="d-flex justify-content-between muted"><span>السقف {{ number_format($customer->credit_limit) }}</span><span class="num">{{ $u }}%</span></div>
        <div class="meter {{ $u >= 100 ? 'over' : ($u >= 80 ? 'hot' : '') }} mt-1"><i style="width:{{ min(100, $u) }}%"></i></div>
      @else
        <div class="muted">بلا سقف محدد</div>
      @endif
    </div>
  </div>
</div>
<div class="panel p-0 table-responsive">
<table class="table align-middle mb-0">
  <thead><tr><th>التاريخ</th><th>البيان</th><th>الاستحقاق</th><th>عليه</th><th>له</th><th>الرصيد</th></tr></thead>
  <tbody>
  @forelse($rows as $r)
    <tr>
      <td class="num">{{ $r['date']->format('Y-m-d') }}</td>
      <td>
        @if(! empty($r['sale']))
          <a href="{{ route('sales.show', $r['sale']) }}" class="text-decoration-none">{{ $r['text'] }}</a>
        @elseif(! empty($r['payment']))
          <a href="{{ route('payments.show', $r['payment']) }}" class="text-decoration-none">{{ $r['text'] }}</a>
        @else
          {{ $r['text'] }}
        @endif
      </td>
      <td class="num {{ $r['due'] && $r['due']->isPast() ? 'warn' : 'muted' }}">{{ $r['due'] ? $r['due']->format('Y-m-d') : '' }}</td>
      <td class="num">{{ $r['debit'] ? number_format($r['debit']) : '' }}</td>
      <td class="num okc">{{ $r['credit'] ? number_format($r['credit']) : '' }}</td>
      <td class="num fw-medium">{{ number_format($r['balance']) }}</td>
    </tr>
  @empty
    <tr><td colspan="6" class="text-center muted py-4">لا توجد حركات. سجّل أول فاتورة لهذا العميل.</td></tr>
  @endforelse
  </tbody>
</table>
</div>
@endsection
