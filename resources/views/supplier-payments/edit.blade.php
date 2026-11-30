@extends('layouts.app')
@section('title', 'تعديل سند صرف #'.$payment->id)
@section('content')
<h1 class="h4 mb-1">تعديل سند صرف #{{ $payment->id }}</h1>
<p class="muted">المورد: <b>{{ $party->name }}</b> (لا يتغير هنا. لتغييره ألغِ السند وأنشئ سنداً جديداً)</p>
<form method="post" action="{{ route('supplier-payments.update', $payment) }}" class="panel">
  @csrf @method('PUT')
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label">المبلغ</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount', $payment->amount + 0) }}" required></div>
    <div class="col-md-4"><label class="form-label">التاريخ</label><input type="date" name="paid_at" class="form-control" value="{{ old('paid_at', $payment->paid_at->toDateString()) }}" required></div>
    <div class="col-md-4"><label class="form-label">طريقة الدفع</label>
      <select name="method" class="form-select">@foreach(['نقداً', 'تحويل', 'شيك'] as $m)<option @selected(old('method', $payment->method) === $m)>{{ $m }}</option>@endforeach</select></div>
    <div class="col-12"><label class="form-label">ملاحظة</label><input name="note" class="form-control" value="{{ old('note', $payment->note) }}"></div>
  </div>
  <div class="form-text mt-2">عند التعديل يُعكس قيد الصندوق القديم ويُسجَّل الجديد إن كانت الطريقة نقداً.</div>
  <div class="mt-3 d-flex gap-2"><button class="btn btn-main">حفظ التعديل</button><a href="{{ route('supplier-payments.show', $payment) }}" class="btn btn-outline-secondary">رجوع</a></div>
</form>
@endsection
