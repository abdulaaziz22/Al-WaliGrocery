@extends('layouts.app')
@section('title', 'البضاعة')
@section('content')
<style>
.product-table{min-width:900px}.unit-cell{display:flex;flex-wrap:wrap;gap:.3rem;min-width:145px}.unit-pill{display:inline-block;background:#e8f3f3;color:#285b5b;border-radius:999px;padding:.25rem .55rem;font-size:.82rem;white-space:nowrap}.unit-carton{background:#fff4d6;color:#825b00}
.product-details{border:1px solid var(--line);background:#fff;border-radius:8px;overflow:hidden}.product-details summary{cursor:pointer;list-style:none;padding:1rem 1.25rem;font-weight:600}.product-details summary::-webkit-details-marker{display:none}.product-details summary::before{content:'＋';margin-left:.45rem;color:var(--muted)}.product-details[open] summary{border-bottom:1px solid var(--line);background:#f7f9fa}.product-details[open] summary::before{content:'−'}.details-body{padding:1.25rem}.product-kpi{min-height:84px}
</style>
@php $cur = \App\Models\Setting::currency(); $costs = auth()->user()->hasPerm('view_costs'); $manage = auth()->user()->hasPerm('manage_products'); @endphp
<div class="d-flex justify-content-between align-items-center mb-1"><h1 class="h4 mb-0">البضاعة</h1>@if($manage && $costs)<a href="{{ route('products.bulk') }}" class="btn btn-main">إدخال سريع (جدول)</a>@endif</div>
<p class="muted small mb-3">الوحدة الأساسية هي الحبة، ويمكن تعريف الكرتون وعدد الحبات داخله لكل صنف.</p>

<div class="row g-3 mb-3">
  <div class="col-sm-4"><div class="panel product-kpi"><div class="muted small">الأصناف المعروضة</div><div class="h5 mb-0">{{ number_format($products->count()) }}</div></div></div>
  <div class="col-sm-4"><div class="panel product-kpi"><div class="muted small">التصنيفات في النتائج</div><div class="h5 mb-0">{{ number_format($products->pluck('category')->filter()->unique()->count()) }}</div></div></div>
  <div class="col-sm-4"><div class="panel product-kpi"><div class="muted small">إجمالي الكمية</div><div class="h5 mb-0">{{ rtrim(rtrim(number_format($products->sum('qty'), 2), '0'), '.') }}</div></div></div>
</div>

@if($manage && $costs)
<details class="product-details mb-3">
  <summary>استيراد من ملف إكسل <span class="muted small fw-normal">إضافة أو تحديث عدة أصناف دفعة واحدة</span></summary>
  <div class="details-body">
    <form method="post" action="{{ route('products.import') }}" enctype="multipart/form-data">
      @csrf
      <p class="muted small mb-2">الأعمدة المطلوبة: الصنف، الوحدة، الكمية، الكلفة، وعمود اختياري: الباركود. عمود الإجمالي يُحسب تلقائياً. الصنف الموجود بنفس الاسم تتحدّث كميته وكلفته.</p>
      <div class="row g-2 align-items-end">
        <div class="col-md-6"><label class="form-label">الملف</label><input type="file" name="file" accept=".xlsx,.xls,.csv" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label">هامش الربح للأصناف الجديدة %</label><input type="number" name="margin" min="0" step="0.1" value="0" class="form-control"></div>
        <div class="col-md-3"><button class="btn btn-main w-100">استيراد</button></div>
      </div>
      <div class="form-text">سعر البيع للصنف الجديد = الكلفة + الهامش، ويمكنك تعديله لاحقاً.</div>
    </form>
  </div>
</details>
@endif

@if($manage)
<details class="product-details mb-3" open>
  <summary>إضافة صنف جديد <span class="muted small fw-normal">الاسم والتصنيف والوحدات والأسعار</span></summary>
  <div class="details-body">
    <form method="post" action="{{ route('products.store') }}">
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
  </div>
</details>
@endif

<form method="get" class="panel mb-3">
  <div class="row g-2 align-items-end">
    <div class="col-md-7"><label class="form-label">بحث سريع</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="اسم الصنف أو الباركود"></div>
    <div class="col-md-3"><label class="form-label">التصنيف</label><select name="category" class="form-select"><option value="">كل التصنيفات</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>@endforeach</select></div>
    <div class="col-md-2 d-flex gap-2"><button class="btn btn-main flex-fill">بحث</button><a class="btn btn-outline-secondary" href="{{ route('products.index') }}">مسح</a></div>
  </div>
</form>

<div class="panel p-0 table-responsive">
<table class="table align-middle mb-0 product-table">
  <thead><tr><th>الصنف</th><th>التصنيف</th><th>الباركود</th><th>الوحدات</th><th>الكمية</th>@if($costs)<th>الكلفة</th>@endif<th>سعر البيع</th>@if($costs)<th>إجمالي الكلفة</th>@endif<th></th></tr></thead>
  <tbody>
  @forelse($products as $p)
    <tr>
      <td class="fw-medium">{{ $p->name }}</td><td>@if($p->category)<span class="badge status-neutral">{{ $p->category }}</span>@else<span class="muted">—</span>@endif</td><td class="num">{{ $p->barcode }}</td><td class="unit-cell"><span class="unit-pill">{{ $p->unit }}</span>@if($p->carton_qty)<span class="unit-pill unit-carton">كرتون × {{ rtrim(rtrim(number_format($p->carton_qty, 2), '0'), '.') }}</span>@endif</td>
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
  @if($costs)<tfoot><tr class="fw-medium"><td colspan="7">إجمالي قيمة البضاعة بالكلفة</td><td class="num">{{ number_format($products->sum(fn ($p) => $p->qty * $p->cost), 2) }} {{ $cur }}</td><td></td></tr></tfoot>@endif
  @endif
</table>
</div>
@endsection
