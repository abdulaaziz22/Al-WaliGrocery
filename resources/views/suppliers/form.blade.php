@extends('layouts.app')
@section('title', $supplier->exists ? 'تعديل مورد' : 'مورد جديد')
@section('content')
<h1 class="h4 mb-3">{{ $supplier->exists ? 'تعديل بيانات '.$supplier->name : 'مورد جديد' }}</h1>
<form method="post" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="panel">
  @csrf @if($supplier->exists) @method('PUT') @endif
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">الاسم</label><input name="name" class="form-control" value="{{ old('name', $supplier->name) }}" required></div>
    <div class="col-md-6"><label class="form-label">الجوال</label><input name="phone" dir="ltr" class="form-control text-end" value="{{ old('phone', $supplier->phone) }}"></div>
    <div class="col-12"><label class="form-label">العنوان</label><input name="address" class="form-control" value="{{ old('address', $supplier->address) }}"></div>
    <div class="col-md-6"><label class="form-label">سقف الدين</label><input type="number" step="0.01" min="0" name="credit_limit" class="form-control" value="{{ old('credit_limit', $supplier->credit_limit) }}" required><div class="form-text">اكتب 0 إذا لا تريد تحديد سقف.</div></div>
    <div class="col-md-6"><label class="form-label">مدة السداد الافتراضية (بالأيام)</label><input type="number" min="0" name="default_days" class="form-control" value="{{ old('default_days', $supplier->default_days) }}" required></div>
    <div class="col-12"><label class="form-label">ملاحظات</label><textarea name="notes" rows="2" class="form-control">{{ old('notes', $supplier->notes) }}</textarea></div>
    @if($supplier->exists)
    <div class="col-12 form-check ms-3"><input type="checkbox" class="form-check-input" name="active" value="1" id="act" @checked(old('active', $supplier->active))><label class="form-check-label" for="act">المورد نشط (يمكن الشراء منه)</label></div>
    @endif
  </div>
  <button class="btn btn-main mt-3">حفظ</button>
</form>
@endsection
