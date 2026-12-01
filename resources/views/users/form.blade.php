@extends('layouts.app')
@section('title', $user->exists ? 'تعديل مستخدم' : 'مستخدم جديد')
@section('content')
@php $perms = \App\Models\User::PERMS; $mine = old('permissions', $user->permissions ?? []); $isAdmin = old('is_admin', $user->is_admin); $self = $user->exists && $user->id === auth()->id(); @endphp
<h1 class="h4 mb-3">{{ $user->exists ? 'تعديل: '.$user->name : 'مستخدم جديد' }}</h1>
<form method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="panel">
  @csrf @if($user->exists) @method('PUT') @endif
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label">الاسم</label><input name="name" value="{{ old('name', $user->name) }}" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label">اسم المستخدم (إنجليزي)</label><input name="username" value="{{ old('username', $user->username) }}" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label">{{ $user->exists ? 'كلمة مرور جديدة (اتركها فارغة بلا تغيير)' : 'كلمة المرور' }}</label><input type="password" name="password" class="form-control" autocomplete="new-password" {{ $user->exists ? '' : 'required' }}></div>
  </div>

  <div class="form-check form-switch mt-3">
    <input type="checkbox" class="form-check-input" name="is_admin" value="1" id="adm" @checked($isAdmin) @disabled($self)>
    <label class="form-check-label" for="adm">مدير (يملك كل الصلاحيات ويدير المستخدمين)</label>
  </div>
  @if($user->exists)
    <div class="form-check form-switch mt-2">
      <input type="checkbox" class="form-check-input" name="active" value="1" id="act" @checked(old('active', $user->active)) @disabled($self)>
      <label class="form-check-label" for="act">الحساب فعّال</label>
    </div>
  @endif

  <div id="permBox" class="mt-4">
    <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
      <h2 class="h6 mb-0 me-2">الصلاحيات</h2>
      <button type="button" class="btn btn-sm btn-outline-dark" data-preset="sales">موظف مبيعات</button>
      <button type="button" class="btn btn-sm btn-outline-dark" data-preset="cashier">مبيعات + صندوق</button>
      <button type="button" class="btn btn-sm btn-outline-dark" data-preset="supervisor">مشرف</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-preset="none">مسح</button>
    </div>
    <div class="row g-2">
      @foreach($perms as $k => $label)
        <div class="col-md-6"><div class="form-check">
          <input type="checkbox" class="form-check-input perm" name="permissions[]" value="{{ $k }}" id="p_{{ $k }}" @checked(in_array($k, $mine))>
          <label class="form-check-label" for="p_{{ $k }}">{{ $label }}</label>
        </div></div>
      @endforeach
    </div>
    <div class="form-text mt-2">كل مستخدم يرى العملاء والبضاعة والفواتير للقراءة. "رؤية الكلفة" تُظهر أسعار الشراء والكلفة وتستخدم في تقارير الأرباح. وأي إلغاء أو تعديل يُسجَّل باسم من قام به.</div>
  </div>
  <div class="mt-3 d-flex gap-2"><button class="btn btn-main">حفظ</button><a href="{{ route('users.index') }}" class="btn btn-outline-secondary">رجوع</a></div>
</form>
<script>
const presets = {
  sales: ['sales'], cashier: ['sales', 'cashbox'],
  supervisor: ['sales', 'purchases', 'edit', 'manage_people', 'manage_products', 'cashbox'], none: []
};
const adm = document.getElementById('adm'), box = document.getElementById('permBox');
const sync = () => { box.style.opacity = adm.checked ? .4 : 1; document.querySelectorAll('.perm').forEach(c => c.disabled = adm.checked); };
adm.addEventListener('change', sync); sync();
document.querySelectorAll('[data-preset]').forEach(b => b.onclick = () => {
  const on = presets[b.dataset.preset]; document.querySelectorAll('.perm').forEach(c => c.checked = on.includes(c.value));
});
</script>
@endsection
