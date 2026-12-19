@extends('layouts.app')
@section('title', 'حوالات البنك')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div><h1 class="h4 mb-1">حوالات البنك</h1><div class="muted small">الحوالات الواردة من هاتف SMS — لا تُسجّل كدفعة إلا بعد اعتماد الموظف.</div></div>
</div>
@if(session('ok'))<div class="alert alert-success">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="panel p-0 overflow-hidden" id="bank-transfers-panel">
<div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>التاريخ</th><th>البنك / المحوّل</th><th>المبلغ</th><th>المرجع</th><th>الحالة</th><th>الإجراء</th></tr></thead>
<tbody>
@forelse($transfers as $t)
<tr>
  <td class="num">{{ optional($t->transferred_at)->format('Y-m-d H:i') ?: '—' }}</td>
  <td>{{ $t->bank ?: '—' }}<div class="muted small">{{ $t->sender_name ?: 'اسم غير متوفر' }}</div></td>
  <td class="num fw-semibold">{{ number_format($t->amount, 2) }} {{ \App\Models\Setting::currency() }}</td>
  <td class="num">{{ $t->reference ?: '—' }}</td>
  <td>@if($t->status === 'pending')<span class="badge text-bg-warning">بانتظار المراجعة</span>@elseif($t->status === 'approved')<span class="badge text-bg-success">معتمدة</span>@else<span class="badge text-bg-secondary">مرفوضة</span>@endif</td>
  <td>
  @if($t->status === 'pending')
    <form method="post" action="{{ route('bank-transfers.approve', $t) }}" class="d-flex flex-wrap gap-1">@csrf
      <select name="customer_id" class="form-select form-select-sm" required><option value="">اختر العميل</option>@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
      <button class="btn btn-sm btn-main">اعتماد</button>
    </form>
    <form method="post" action="{{ route('bank-transfers.reject', $t) }}" class="mt-1">@csrf <input type="hidden" name="rejection_reason" value="رفض يدوي"><button class="btn btn-sm btn-outline-danger">رفض</button></form>
  @else <span class="muted small">{{ $t->reviewer?->name ?: '—' }}</span>@endif
  </td>
</tr>
@empty<tr><td colspan="6" class="text-center muted py-4">لا توجد حوالات واردة.</td></tr>@endforelse
</tbody></table></div></div>
<div class="mt-3" id="bank-transfers-pagination">{{ $transfers->links('pagination::bootstrap-5') }}</div>
<div class="muted small mt-2" id="bank-transfers-live-status">التحديث التلقائي مفعّل</div>
<script>
(() => {
  const panel = document.getElementById('bank-transfers-panel');
  const pagination = document.getElementById('bank-transfers-pagination');
  const status = document.getElementById('bank-transfers-live-status');
  if (!panel || !pagination) return;

  let updating = false;
  const refresh = async () => {
    if (updating || document.hidden) return;
    updating = true;
    try {
      const response = await fetch(window.location.href, {
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
        cache: 'no-store'
      });
      if (!response.ok) return;
      const html = await response.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const nextPanel = doc.getElementById('bank-transfers-panel');
      const nextPagination = doc.getElementById('bank-transfers-pagination');
      if (nextPanel && nextPagination) {
        panel.innerHTML = nextPanel.innerHTML;
        pagination.innerHTML = nextPagination.innerHTML;
        if (status) status.textContent = 'التحديث التلقائي مفعّل — آخر تحديث الآن';
      }
    } catch (e) {
      if (status) status.textContent = 'تعذر التحديث مؤقتًا؛ سيُعاد المحاولة تلقائيًا.';
    } finally {
      updating = false;
    }
  };

  window.setInterval(refresh, 5000);
})();
</script>
@endsection
