@extends('layouts.app')
@section('title', 'النسخ الاحتياطي')
@section('content')
@php
  $hs = fn ($b) => $b >= 1048576 ? number_format($b / 1048576, 2).' MB' : number_format($b / 1024, 1).' KB';
  $labels = ['manual' => ['يدوية', 'text-bg-secondary'], 'auto' => ['تلقائية', 'text-bg-success'], 'before-restore' => ['قبل استعادة', 'text-bg-warning']];
  $stale = ! $last || $last->lt(now()->subDays(2));
@endphp
<h1 class="h4 mb-1">النسخ الاحتياطي</h1>
<p class="muted small">كل بياناتك في ملف واحد ({{ $dbName ?? 'غير مدعوم' }}). النسخ الاحتياطي يحميها من التلف أو الحذف أو العطل.</p>

@if($restored)<div class="alert alert-success">تمت الاستعادة. افتح القوائم وتحقق من البيانات. وقد حُفظت نسخة بالبيانات السابقة باسم "قبل استعادة" إن احتجتها.</div>@endif
@unless($supported)
  <div class="alert alert-warning">النسخ الاحتياطي من هنا يعمل مع قاعدة SQLite فقط. قاعدتك الحالية من نوع آخر، فاستخدم أدوات النسخ الخاصة بها.</div>
@else
  @if($stale)<div class="alert alert-danger">{{ $last ? 'آخر نسخة احتياطية كانت '.$last->diffForHumans().'.' : 'لا توجد أي نسخة احتياطية بعد.' }} أنشئ نسخة الآن.</div>@endif

  <div class="row g-3 mb-3">
    <div class="col-md-4"><div class="panel"><div class="muted small">حجم قاعدة البيانات</div><div class="h5 mb-0 num">{{ $hs($dbSize) }}</div></div></div>
    <div class="col-md-4"><div class="panel"><div class="muted small">آخر نسخة</div><div class="h5 mb-0 num">{{ $last ? $last->format('Y-m-d H:i') : '—' }}</div></div></div>
    <div class="col-md-4"><div class="panel"><div class="muted small">النسخ الإضافي (مكان آخر)</div>
      <div class="{{ $extra['ok'] ? 'okc' : 'warn' }}">{{ $extra['ok'] ? 'مفعّل: '.$extra['path'] : 'غير مفعّل' }}</div></div></div>
  </div>

  <div class="panel mb-3">
    <form method="post" action="{{ route('backups.store') }}" class="d-flex flex-wrap gap-2 align-items-center">
      @csrf
      <button class="btn btn-main">إنشاء نسخة احتياطية الآن</button>
      <span class="muted small">تُؤخذ نسخة تلقائية أيضاً عند فتح الصفحة الرئيسية إذا مضى يوم على آخر نسخة، ويُحتفظ بآخر {{ config('backup.keep') }} نسخة تلقائية.</span>
    </form>
    @unless($extra['ok'])
      <div class="form-text mt-2">النسخ على نفس الجهاز لا يحميك من ضياع الجهاز نفسه. حمّل نسخة بين وقت وآخر إلى فلاش أو بريدك، أو فعّل النسخ الإضافي بإضافة <code>BACKUP_EXTRA_PATH="D:\Backups"</code> في ملف <code>.env</code> (مجلد على فلاش أو قرص خارجي أو مجلد مزامنة سحابية).</div>
    @endunless
  </div>

  <div class="panel p-0 table-responsive mb-3">
  <table class="table align-middle mb-0">
    <thead><tr><th>التاريخ</th><th>النوع</th><th>الحجم</th><th>الملف</th><th></th></tr></thead>
    <tbody>
    @forelse($backups as $b)
      <tr>
        <td class="num">{{ $b['time']->format('Y-m-d H:i') }}</td>
        <td><span class="badge {{ $labels[$b['label']][1] }}">{{ $labels[$b['label']][0] }}</span></td>
        <td class="num">{{ $hs($b['size']) }}</td>
        <td class="muted small num">{{ $b['name'] }}</td>
        <td>
          <div class="d-flex flex-wrap gap-1 justify-content-end">
            <a href="{{ route('backups.download', $b['name']) }}" class="btn btn-sm btn-outline-dark">تحميل</a>
            <form method="post" action="{{ route('backups.restore', $b['name']) }}" onsubmit="return confirm('استعادة هذه النسخة؟ ستُستبدل كل البيانات الحالية ببيانات النسخة (وتُحفظ نسخة أمان بالبيانات الحالية قبل الاستبدال).')">@csrf<button class="btn btn-sm btn-outline-secondary">استعادة</button></form>
            <form method="post" action="{{ route('backups.destroy', $b['name']) }}" onsubmit="return confirm('حذف هذه النسخة نهائياً؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">حذف</button></form>
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="text-center muted py-4">لا توجد نسخ بعد.</td></tr>
    @endforelse
    </tbody>
  </table>
  </div>

  <form method="post" action="{{ route('backups.restoreUpload') }}" enctype="multipart/form-data" class="panel"
        onsubmit="return confirm('استعادة من هذا الملف؟ ستُستبدل كل البيانات الحالية (وتُحفظ نسخة أمان قبل الاستبدال).')">
    @csrf
    <h2 class="h6">استعادة من ملف على جهازك</h2>
    <div class="row g-2 align-items-end">
      <div class="col-md-8"><input type="file" name="db" class="form-control" required></div>
      <div class="col-md-4"><button class="btn btn-outline-danger w-100">استعادة من الملف</button></div>
    </div>
    <div class="form-text">يقبل ملف نسخة سبق تحميلها من هذه الصفحة. يُفحص الملف قبل الاستعادة. وحجم الرفع الأقصى يحدده إعداد <code>upload_max_filesize</code> في php.ini.</div>
  </form>
@endunless
@endsection
