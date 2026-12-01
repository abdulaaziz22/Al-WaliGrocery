@extends('layouts.app')
@section('title', 'المستخدمون')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">المستخدمون والصلاحيات</h1>
  <a href="{{ route('users.create') }}" class="btn btn-main">إضافة مستخدم</a>
</div>
<div class="panel p-0 table-responsive">
<table class="table align-middle mb-0">
  <thead><tr><th>الاسم</th><th>اسم المستخدم</th><th>الدور</th><th>الصلاحيات</th><th>الحالة</th><th></th></tr></thead>
  <tbody>
  @foreach($users as $u)
    <tr class="{{ $u->active ? '' : 'opacity-50' }}">
      <td class="fw-medium">{{ $u->name }}</td>
      <td class="num">{{ $u->username }}</td>
      <td><span class="badge {{ $u->is_admin ? 'text-bg-dark' : 'text-bg-secondary' }}">{{ $u->is_admin ? 'مدير' : 'موظف' }}</span></td>
      <td class="small muted">{{ $u->is_admin ? 'كل الصلاحيات' : (count($u->permissions ?? []) ? count($u->permissions).' من '.count(\App\Models\User::PERMS) : 'عرض فقط') }}</td>
      <td>{!! $u->active ? '<span class="okc">فعّال</span>' : '<span class="bad">معطّل</span>' !!}</td>
      <td class="text-start"><a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-outline-secondary">تعديل</a></td>
    </tr>
  @endforeach
  </tbody>
</table>
</div>
<p class="muted small mt-3">المدير يملك كل الصلاحيات. الموظف يرى العملاء والبضاعة والفواتير للقراءة فقط، ويحصل على ما تحدده له أدناه.</p>
@endsection
