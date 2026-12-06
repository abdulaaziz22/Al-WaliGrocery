@extends('layouts.app')
@section('title', 'تعديل صنف')
@section('content')
<h1 class="h4 mb-3">تعديل الصنف: {{ $product->name }}</h1>
<form method="post" action="{{ route('products.update', $product) }}" class="panel">
  @csrf @method('PUT')
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">اسم الصنف</label><input name="name" class="form-control" value="{{ old('name', $product->name) }}" required></div>
    <div class="col-md-4"><label class="form-label">التصنيف</label><input name="category" class="form-control" value="{{ old('category', $product->category) }}"></div>
    <div class="col-md-4"><label class="form-label">الوحدة الأساسية</label><input name="unit" class="form-control" value="{{ old('unit', $product->unit) }}" required></div>
    <div class="col-md-4"><label class="form-label">حبات/كرتون</label><input type="number" step="0.01" min="0.01" name="carton_qty" class="form-control" value="{{ old('carton_qty', $product->carton_qty) }}"></div>
    <div class="col-12"><label class="form-label">الباركود</label><input name="barcode" class="form-control" inputmode="numeric" autocomplete="off" value="{{ old('barcode', $product->barcode) }}"></div>
    <div class="col-md-4"><label class="form-label">الكمية (التغيير يُسجَّل كحركة تسوية)</label><input type="number" step="0.01" min="0" name="qty" class="form-control" value="{{ old('qty', $product->qty + 0) }}" required></div>
    @if(auth()->user()->hasPerm('view_costs'))<div class="col-md-4"><label class="form-label">الكلفة</label><input type="number" step="0.01" min="0" name="cost" class="form-control" value="{{ old('cost', $product->cost + 0) }}" required></div>@else<input type="hidden" name="cost" value="{{ $product->cost + 0 }}">@endif
    <div class="col-md-4"><label class="form-label">سعر البيع</label><input type="number" step="0.01" min="0" name="price" class="form-control" value="{{ old('price', $product->price + 0) }}" required></div>
    <div class="col-md-4"><label class="form-label">سعر الكرتون</label><input type="number" step="0.01" min="0" name="carton_price" class="form-control" value="{{ old('carton_price', $product->carton_price) }}"></div>
  </div>
  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-main">حفظ</button>
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">إلغاء</a>
  </div>
</form>
@endsection
