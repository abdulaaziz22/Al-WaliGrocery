@extends('layouts.app')
@section('content')
<h1 class="h4 mb-2">الرئيسية</h1>
@if($canBackup)
<div class="small mb-4 {{ ! $lastBackup || $lastBackup->lt(now()->subDays(2)) ? 'bad' : 'muted' }}">آخر نسخة احتياطية: {{ $lastBackup ? $lastBackup->format('Y-m-d H:i') : 'لا توجد' }} — <a href="{{ route('backups.index') }}">إدارة النسخ</a></div>
@endif
<div class="panel mb-4">
  <div class="muted">إجمالي المبالغ المستحقة على {{ $count }} عميل</div>
  <div class="display-6 num {{ $overdue->count() ? 'bad' : '' }}">{{ number_format($totalDebt) }} <small class="fs-6 muted">{{ \App\Models\Setting::currency() }}</small></div>
</div>
@if($canCash)
<div class="panel mb-4">
  <div class="muted">رصيد الصندوق</div>
  <div class="h3 mb-0 num {{ $cash < 0 ? 'bad' : '' }}"><span dir="ltr">{{ number_format($cash, 2) }}</span> <small class="fs-6 muted">{{ \App\Models\Setting::currency() }}</small></div>
</div>
@endif
<div class="row g-3">
  <div class="col-lg-7">
    <div class="panel">
      <h2 class="h6 mb-3">متأخرون عن موعد السداد</h2>
      @forelse($overdue as $c)
        <a href="{{ route('customers.show', $c) }}" class="d-flex justify-content-between text-decoration-none text-reset py-2 border-bottom">
          <span>{{ $c->name }}</span><span class="num bad">{{ number_format($c->overdue) }} {{ \App\Models\Setting::currency() }}</span>
        </a>
      @empty
        <p class="muted mb-0">لا يوجد متأخرون. كل الفواتير المستحقة مسددة.</p>
      @endforelse
    </div>
  </div>
  <div class="col-lg-5">
    <div class="panel">
      <h2 class="h6 mb-3">اقتربوا من السقف</h2>
      @forelse($nearLimit as $c)
        <a href="{{ route('customers.show', $c) }}" class="d-block text-decoration-none text-reset py-2 border-bottom">
          <div class="d-flex justify-content-between"><span>{{ $c->name }}</span><span class="num {{ $c->usage >= 100 ? 'bad' : 'warn' }}">{{ $c->usage }}%</span></div>
          <div class="meter {{ $c->usage >= 100 ? 'over' : 'hot' }} mt-1"><i style="width:{{ min(100, $c->usage) }}%"></i></div>
        </a>
      @empty
        <p class="muted mb-0">لا أحد قريب من سقفه.</p>
      @endforelse
    </div>
  </div>
</div>

@if($canPur)
<h2 class="h6 muted mt-4 mb-2">الموردون</h2>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="panel"><div class="muted">إجمالي المستحق للموردين</div>
      <div class="h3 mb-0 num {{ $supOverdue->count() ? 'warn' : '' }}">{{ number_format($owed) }} <small class="fs-6 muted">{{ \App\Models\Setting::currency() }}</small></div></div>
  </div>
  <div class="col-lg-7">
    <div class="panel">
      <h2 class="h6 mb-3">موردون حان موعد سدادهم</h2>
      @forelse($supOverdue as $c)
        <a href="{{ route('suppliers.show', $c) }}" class="d-flex justify-content-between text-decoration-none text-reset py-2 border-bottom">
          <span>{{ $c->name }}</span><span class="num warn">{{ number_format($c->overdue) }} {{ \App\Models\Setting::currency() }}</span>
        </a>
      @empty
        <p class="muted mb-0">لا توجد مستحقات متأخرة للموردين.</p>
      @endforelse
    </div>
  </div>
</div>
@endif
@endsection
