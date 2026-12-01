@extends('layouts.guest')
@section('title', 'إنشاء حساب المدير')
@section('content')
<h1 class="h5 mb-1">إعداد أول مرة</h1>
<p class="text-secondary small">أنشئ حساب المدير. هذا الحساب يملك كل الصلاحيات، ومنه تضيف بقية المستخدمين. أنشئه الآن قبل أن تشارك الرابط مع أحد.</p>
<form method="post" action="{{ route('setup.store') }}">
  @csrf
  <div class="mb-3"><label class="form-label">الاسم</label><input name="name" value="{{ old('name') }}" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">اسم المستخدم (إنجليزي)</label><input name="username" value="{{ old('username') }}" class="form-control" autocomplete="username" required></div>
  <div class="mb-3"><label class="form-label">كلمة المرور (6 أحرف على الأقل)</label><input type="password" name="password" class="form-control" autocomplete="new-password" required></div>
  <div class="mb-3"><label class="form-label">تأكيد كلمة المرور</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required></div>
  <button class="btn btn-main w-100">إنشاء الحساب</button>
</form>
@endsection
