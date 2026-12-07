@extends('layouts.app')
@section('content')
<style>
.dash-kpi{height:100%;border-top:3px solid var(--accent)}.dash-kpi.kpi-danger{border-top-color:var(--bad)}.dash-kpi.kpi-warn{border-top-color:var(--warn)}.dash-kpi.kpi-ok{border-top-color:var(--ok)}
.dash-list a{border-radius:6px;padding-inline:.5rem!important}.dash-list a:hover{background:#f6f9f9}
.mini-bar{height:8px;background:#edf0f2;border-radius:99px;overflow:hidden}.mini-bar i{display:block;height:100%;background:var(--accent);border-radius:99px}.mini-bar i.danger{background:var(--bad)}
</style>
<h1 class="h4 mb-2">الرئيسية</h1>
@if($canBackup)
<div class="small mb-4 {{ ! $lastBackup || $lastBackup->lt(now()->subDays(2)) ? 'bad' : 'muted' }}">آخر نسخة احتياطية: {{ $lastBackup ? $lastBackup->format('Y-m-d H:i') : 'لا توجد' }} — <a href="{{ route('backups.index') }}">إدارة النسخ</a></div>
@endif
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="panel dash-kpi {{ $overdue->count() ? 'kpi-danger' : 'kpi-ok' }}"><div class="muted small">إجمالي أرصدة العملاء</div><div class="h4 mb-1 num">{{ number_format($totalDebt) }} <small class="muted">{{ \App\Models\Setting::currency() }}</small></div><div class="small muted">{{ $count }} عميل</div></div></div>
  <div class="col-6 col-xl-3"><div class="panel dash-kpi {{ $overdue->count() ? 'kpi-danger' : 'kpi-ok' }}"><div class="muted small">المتأخرون</div><div class="h4 mb-1 num {{ $overdue->count() ? 'bad' : 'okc' }}">{{ $overdue->count() }}</div><div class="small muted">عميل يحتاج متابعة</div></div></div>
  @if($canCash)<div class="col-6 col-xl-3"><div class="panel dash-kpi {{ $cash < 0 ? 'kpi-danger' : 'kpi-ok' }}"><div class="muted small">رصيد الصندوق</div><div class="h4 mb-1 num {{ $cash < 0 ? 'bad' : '' }}">{{ number_format($cash, 2) }} <small class="muted">{{ \App\Models\Setting::currency() }}</small></div><div class="small muted">الرصيد الحالي</div></div></div>@endif
  <div class="col-6 col-xl-3"><div class="panel dash-kpi {{ $nearLimit->count() ? 'kpi-warn' : 'kpi-ok' }}"><div class="muted small">قرب سقف الائتمان</div><div class="h4 mb-1 num {{ $nearLimit->count() ? 'warn' : 'okc' }}">{{ $nearLimit->count() }}</div><div class="small muted">عميل عند 80% أو أكثر</div></div></div>
</div>
@php $debtValue = max(0, (float) $totalDebt); $overdueValue = (float) $overdue->sum('overdue'); $overdueRatio = $debtValue > 0 ? min(100, round($overdueValue / $debtValue * 100)) : 0; @endphp
<div class="panel mb-4">
  <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h6 mb-0">ملخص أرصدة العملاء</h2><span class="muted small">مؤشر المتأخرات</span></div>
  <div class="row g-3">
    <div class="col-md-6"><div class="d-flex justify-content-between small mb-1"><span>إجمالي الرصيد</span><b class="num">{{ number_format($debtValue, 2) }} {{ \App\Models\Setting::currency() }}</b></div><div class="mini-bar"><i style="width:100%"></i></div></div>
    <div class="col-md-6"><div class="d-flex justify-content-between small mb-1"><span>المتأخر من الرصيد</span><b class="num bad">{{ number_format($overdueValue, 2) }} {{ \App\Models\Setting::currency() }}</b></div><div class="mini-bar"><i class="danger" style="width:{{ $overdueRatio }}%"></i></div><div class="muted small mt-1">{{ $overdueRatio }}% من إجمالي الرصيد</div></div>
  </div>
</div>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="panel dash-list">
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
