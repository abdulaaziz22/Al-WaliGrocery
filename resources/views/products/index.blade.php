@extends('layouts.app')
@section('title', 'البضاعة')
@section('content')
@php $cur = \App\Models\Setting::currency(); $costs = auth()->user()->hasPerm('view_costs'); $manage = auth()->user()->hasPerm('manage_products'); @endphp
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h4 mb-0">البضاعة</h1>@if($manage && $costs)<a href="{{ route('products.bulk') }}" class="btn btn-main">إدخال سريع (جدول)</a>@endif</div>

@if($manage && $costs)
<form method="post" action="{{ route('products.import') }}" enctype="multipart/form-data" class="panel mb-3">
  @csrf
  <h2 class="h6">استيراد من ملف إكسل</h2>
  <p class="muted small mb-2">الأعمدة المطلوبة: الصنف، الوحدة، الكمية، الكلفة، وعمود اختياري: الباركود. عمود الإجمالي يُحسب تلقائياً. الصنف الموجود بنفس الاسم تتحدّث كميته وكلفته.</p>
  <div class="row g-2 align-items-end">
    <div class="col-md-6"><label class="form-label">الملف</label><input type="file" name="file" accept=".xlsx,.xls,.csv" class="form-control" required></div>
    <div class="col-md-3"><label class="form-label">هامش الربح للأصناف الجديدة %</label><input type="number" name="margin" min="0" step="0.1" value="0" class="form-control"></div>
    <div class="col-md-3"><button class="btn btn-main w-100">استيراد</button></div>
  </div>
  <div class="form-text">سعر البيع للصنف الجديد = الكلفة + الهامش، ويمكنك تعديله لاحقاً.</div>
</form>
@endif

@if($manage)
<form method="post" action="{{ route('products.store') }}" class="panel mb-3">
  @csrf
  <div class="row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">اسم الصنف</label><input name="name" class="form-control" required></div>
    <div class="col-md-2"><label class="form-label">التصنيف</label><input name="category" class="form-control" placeholder="مثلاً: مشروبات"></div>
    <div class="col-md-2"><label class="form-label">الباركود</label><input name="barcode" class="form-control" inputmode="numeric" autocomplete="off"></div>
    <div class="col-md-1"><label class="form-label">الوحدة الأساسية</label><input name="unit" class="form-control" value="حبة" required></div>
    <div class="col-md-1"><label class="form-label">حبات/كرتون</label><input type="number" step="0.01" min="0.01" name="carton_qty" class="form-control"></div>
    <div class="col-md-1"><label class="form-label">الكمية</label><input type="number" step="0.01" min="0" name="qty" class="form-control" value="0"></div>
    @if($costs)<div class="col-md-2"><label class="form-label">الكلفة</label><input type="number" step="0.01" min="0" name="cost" class="form-control" value="0"></div>@else<input type="hidden" name="cost" value="0">@endif
    <div class="col-md-2"><label class="form-label">سعر البيع</label><input type="number" step="0.01" min="0" name="price" class="form-control" required></div>
    <div class="col-md-2"><label class="form-label">سعر الكرتون</label><input type="number" step="0.01" min="0" name="carton_price" class="form-control"></div>
    <div class="col-md-1"><button class="btn btn-main w-100">إضافة</button></div>
  </div>
</form>
@endif

<form class="mb-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="ابحث باسم الصنف أو الباركود"></form>

<div class="panel p-0 table-responsive">
<table class="table align-middle mb-0">
  <thead><tr><th>الصنف</th><th>التصنيف</th><th>الباركود</th><th>الوحدات</th><th>الكمية</th>@if($costs)<th>الكلفة</th>@endif<th>سعر البيع</th>@if($costs)<th>إجمالي الكلفة</th>@endif<th></th></tr></thead>
  <tbody>
  @forelse($products as $p)
    <tr>
      <td>{{ $p->name }}</td><td>{{ $p->category ?: '—' }}</td><td class="num">{{ $p->barcode }}</td><td>{{ $p->unit }}@if($p->carton_qty) / كرتون ({{ rtrim(rtrim(number_format($p->carton_qty, 2), '0'), '.') }})@endif</td>
      <td class="num">{{ rtrim(rtrim(number_format($p->qty, 2), '0'), '.') }}</td>
      @if($costs)<td class="num">{{ number_format($p->cost, 2) }}</td>@endif
      <td class="num">{{ number_format($p->price, 2) }}</td>
      @if($costs)<td class="num">{{ number_format($p->qty * $p->cost, 2) }}</td>@endif
      <td class="text-start"><div class="d-flex gap-1 justify-content-end"><a href="{{ route('stock.product', $p) }}" class="btn btn-sm btn-outline-dark">الحركات</a>@if($manage)<a href="{{ route('products.edit', $p) }}" class="btn btn-sm btn-outline-secondary">تعديل</a>@endif @if($manage)<form method="post" action="{{ route('products.destroy', $p) }}" onsubmit="return confirm('حذف هذا الصنف؟ الفواتير السابقة تبقى كما هي.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">حذف</button></form>@endif</div></td>
    </tr>
  @empty
    <tr><td colspan="8" class="text-center muted py-4">لا توجد أصناف. استورد ملف إكسل أو أضف أول صنف يدوياً.</td></tr>
  @endforelse
  </tbody>
  @if($products->count())
  @if($costs)<tfoot><tr class="fw-medium"><td colspan="6">إجمالي قيمة البضاعة بالكلفة</td><td class="num">{{ number_format($products->sum(fn ($p) => $p->qty * $p->cost), 2) }} {{ $cur }}</td><td></td></tr></tfoot>@endif
  @endif
</table>
</div>
@endsection
