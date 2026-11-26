@extends('layouts.app')
@section('title', 'دفعة لمورد')
@section('content')
<h1 class="h4 mb-3">دفعة لمورد</h1>
<form method="post" action="{{ route('supplier-payments.store') }}" class="panel">
  @csrf
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">المورد</label>
      <select name="supplier_id" class="form-select" required>
        <option value="">اختر المورد</option>
        @foreach($suppliers as $c)<option value="{{ $c->id }}" @selected(old('supplier_id', $selected) == $c->id)>{{ $c->name }} — المستحق له {{ number_format($c->balance) }}</option>@endforeach
      </select></div>
    <div class="col-md-3"><label class="form-label">المبلغ</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required></div>
    <div class="col-md-3"><label class="form-label">التاريخ</label><input type="date" name="paid_at" class="form-control" value="{{ old('paid_at', now()->toDateString()) }}" required></div>
    <div class="col-md-4"><label class="form-label">طريقة الدفع</label>
      <select name="method" class="form-select"><option>نقداً</option><option>تحويل</option><option>شيك</option></select><div class="form-text">الدفع النقدي يُخصم من الصندوق تلقائياً.</div></div>
    <div class="col-md-8"><label class="form-label">ملاحظة</label><input name="note" class="form-control" value="{{ old('note') }}"></div>
  </div>
  <button class="btn btn-main mt-3">حفظ الدفعة</button>
</form>
@endsection
