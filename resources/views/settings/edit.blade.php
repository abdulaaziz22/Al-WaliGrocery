@extends('layouts.app')
@section('title', 'بيانات المتجر')
@section('content')
<h1 class="h4 mb-1">بيانات المتجر</h1>
<p class="muted small">تظهر في رأس وتذييل الفواتير والسندات (A4 والإيصال الصغير).</p>
<form method="post" action="{{ route('settings.update') }}" class="panel">
  @csrf @method('PUT')
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">اسم المتجر</label><input name="store_name" class="form-control" value="{{ old('store_name', $s['name']) }}" required></div>
    <div class="col-md-6"><label class="form-label">المكان</label><input name="store_location" class="form-control" value="{{ old('store_location', $s['location']) }}"></div>
    <div class="col-md-6"><label class="form-label">رقم الهاتف</label><input name="store_phone" class="form-control" value="{{ old('store_phone', $s['phone']) }}"></div>
    <div class="col-md-6"><label class="form-label">عبارة أسفل الفاتورة</label><input name="receipt_footer" class="form-control" value="{{ old('receipt_footer', $s['footer']) }}"></div>
    <div class="col-md-6"><label class="form-label">العملة</label><select name="currency" class="form-select"><option value="SAR" @selected(old('currency', \App\Models\Setting::val('currency', 'SAR')) === 'SAR')>ريال سعودي (ر.س)</option><option value="YER" @selected(old('currency', \App\Models\Setting::val('currency', 'SAR')) === 'YER')>ريال يمني (ر.ي)</option></select></div>
    <div class="col-12"><label class="form-label">الحسابات (كل حساب في سطر)</label>
      <textarea name="store_accounts" rows="3" class="form-control">{{ old('store_accounts', $raw) }}</textarea>
      <div class="form-text">مثال: حسابات عمقي: 254223990</div></div>
  </div>
  <button class="btn btn-main mt-3">حفظ</button>
</form>
@endsection
