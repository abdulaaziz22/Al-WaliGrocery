@extends('layouts.app')
@section('title', $customer->exists ? 'تعديل عميل' : 'عميل جديد')
@section('content')
<h1 class="h4 mb-3">{{ $customer->exists ? 'تعديل بيانات '.$customer->name : 'عميل جديد' }}</h1>
<form method="post" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="panel">
  @csrf @if($customer->exists) @method('PUT') @endif
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">الاسم</label><input name="name" class="form-control" value="{{ old('name', $customer->name) }}" required></div>
    <div class="col-md-6"><label class="form-label">الجوال</label><input name="phone" dir="ltr" class="form-control text-end" value="{{ old('phone', $customer->phone) }}"></div>
    <div class="col-12"><label class="form-label">العنوان</label><input name="address" class="form-control" value="{{ old('address', $customer->address) }}"></div>
    <div class="col-md-6"><label class="form-label">سقف الدين</label><input type="number" step="0.01" min="0" name="credit_limit" class="form-control" value="{{ old('credit_limit', $customer->credit_limit) }}" required><div class="form-text">اكتب 0 إذا لا تريد تحديد سقف.</div></div>
    <div class="col-md-6" id="daysBox"><label class="form-label">مدة السداد (بالأيام)</label><input type="number" min="0" name="default_days" class="form-control" value="{{ old('default_days', $customer->default_days) }}" required></div>
    <div class="col-md-6"><label class="form-label">نظام الاستحقاق</label>
      <select name="due_rule" id="rule" class="form-select">
        <option value="month_end" @selected(old('due_rule', $customer->due_rule ?? 'month_end') == 'month_end')>نهاية الشهر</option>
        <option value="days" @selected(old('due_rule', $customer->due_rule ?? 'month_end') == 'days')>مدة ثابتة بالأيام</option>
      </select></div>
    <div class="col-md-6" id="cutBox"><label class="form-label">يوم القطع في الشهر</label><input type="number" name="cutoff_day" min="1" max="31" class="form-control" value="{{ old('cutoff_day', $customer->cutoff_day ?: 25) }}"><div class="form-text">الفاتورة بعد هذا اليوم يكون استحقاقها نهاية الشهر التالي.</div></div>
    <div class="col-12"><label class="form-label">ملاحظات</label><textarea name="notes" rows="2" class="form-control">{{ old('notes', $customer->notes) }}</textarea></div>
    @if($customer->exists)
    <div class="col-12 form-check ms-3"><input type="checkbox" class="form-check-input" name="active" value="1" id="act" @checked(old('active', $customer->active))><label class="form-check-label" for="act">العميل نشط (يمكن البيع له)</label></div>
    @endif
  </div>
  <button class="btn btn-main mt-3">حفظ</button>
</form>
<script>
const rule = document.getElementById('rule'), cut = document.getElementById('cutBox'), days = document.getElementById('daysBox');
const sync = () => { const me = rule.value === 'month_end'; cut.classList.toggle('d-none', !me); days.classList.toggle('d-none', me); };
rule.onchange = sync; sync();
</script>
@endsection
