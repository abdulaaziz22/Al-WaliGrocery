<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'دفتر الآجل')</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600&display=swap" rel="stylesheet">
<style>
body{font-family:'IBM Plex Sans Arabic',system-ui,sans-serif;background:#eef1f4;color:#1b2a3a;min-height:100vh;display:flex;align-items:center;justify-content:center}
.box{width:100%;max-width:400px;padding:1rem}
.panel{background:#fff;border:1px solid #d9dfe5;border-radius:8px;padding:1.5rem}
.btn-main{background:#0b6e6e;color:#fff;border:0}.btn-main:hover{background:#085858;color:#fff}
input,select{font-size:16px!important}
</style>
</head>
<body>
<div class="box">
  <div class="text-center h4 mb-3">دفتر الآجل</div>
  <div class="panel">
    @if($errors->any())<div class="alert alert-danger py-2">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    @yield('content')
  </div>
</div>
</body>
</html>
