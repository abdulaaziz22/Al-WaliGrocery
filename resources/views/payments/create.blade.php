@extends('layouts.app')
@section('title', 'تسجيل دفعة')
@section('content')
<h1 class="h4 mb-3">تسجيل دفعة</h1>
<form method="post" action="{{ route('payments.store') }}" class="panel">
  @csrf
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">العميل</label>
      <select name="customer_id" class="form-select" required>
        <option value="">اختر العميل</option>
        @foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', $selected) == $c->id)>{{ $c->name }} — المستحق {{ number_format($c->balance) }}</option>@endforeach
      </select></div>
    <div class="col-md-3"><label class="form-label">المبلغ</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required></div>
    <div class="col-md-3"><label class="form-label">التاريخ</label><input type="date" name="paid_at" class="form-control" value="{{ old('paid_at', now()->toDateString()) }}" required></div>
    <div class="col-md-4"><label class="form-label">طريقة الدفع</label>
      <select name="method" class="form-select"><option>نقداً</option><option>تحويل</option><option>شيك</option></select><div class="form-text">الدفع النقدي يُضاف إلى الصندوق تلقائياً.</div></div>
    <div class="col-md-8"><label class="form-label">ملاحظة</label><input name="note" class="form-control" value="{{ old('note') }}"></div>
  </div>
  <button class="btn btn-main mt-3">حفظ الدفعة</button>
</form>
@endsection
