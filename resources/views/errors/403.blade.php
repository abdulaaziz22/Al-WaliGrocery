@extends('layouts.guest')
@section('title', 'غير مصرّح')
@section('content')
<h1 class="h5 mb-2">غير مصرّح</h1>
<p class="mb-3">{{ $exception->getMessage() ?: 'ليست لديك صلاحية لهذه الصفحة.' }}</p>
<a href="{{ url('/') }}" class="btn btn-main w-100">العودة للرئيسية</a>
@endsection
