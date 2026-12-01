@extends('layouts.guest')
@section('title', 'تسجيل الدخول')
@section('content')
<h1 class="h5 mb-3">تسجيل الدخول</h1>
<form method="post" action="{{ route('login.attempt') }}">
  @csrf
  <div class="mb-3"><label class="form-label">اسم المستخدم</label><input name="username" value="{{ old('username') }}" class="form-control" autocomplete="username" autofocus required></div>
  <div class="mb-3"><label class="form-label">كلمة المرور</label><input type="password" name="password" class="form-control" autocomplete="current-password" required></div>
  <div class="form-check mb-3"><input type="checkbox" class="form-check-input" name="remember" value="1" id="rem"><label class="form-check-label" for="rem">تذكّرني على هذا الجهاز</label></div>
  <button class="btn btn-main w-100">دخول</button>
</form>
@endsection
