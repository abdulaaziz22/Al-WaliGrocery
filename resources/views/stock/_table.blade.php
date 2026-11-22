@php $types = \App\Models\StockMovement::TYPES; @endphp
<div class="panel p-0 table-responsive">
<table class="table align-middle mb-0">
  <thead><tr><th>التاريخ</th>@if($showProduct)<th>الصنف</th>@endif<th>الحركة</th><th>الكمية</th><th>الرصيد بعد</th><th>المرجع</th><th>ملاحظة</th></tr></thead>
  <tbody>
  @forelse($movements as $m)
    <tr>
      <td class="num">{{ $m->moved_at->format('Y-m-d') }}</td>
      @if($showProduct)<td>@if($m->product_id)<a href="{{ route('stock.product', $m->product_id) }}" class="text-decoration-none">{{ $m->product_name }}</a>@else{{ $m->product_name }}@endif</td>@endif
      <td><span class="badge {{ $m->qty > 0 ? 'text-bg-success' : 'text-bg-danger' }}">{{ $types[$m->type]['label'] ?? $m->type }}</span></td>
      <td class="num fw-medium {{ $m->qty > 0 ? 'okc' : 'bad' }}"><span dir="ltr">{{ $m->qty > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($m->qty, 2), '0'), '.') }}</span></td>
      <td class="num"><span dir="ltr">{{ rtrim(rtrim(number_format($m->balance_after, 2), '0'), '.') }}</span></td>
      <td>
        @if($m->sale_id)<a href="{{ route('sales.show', $m->sale_id) }}" class="text-decoration-none">فاتورة بيع #{{ $m->sale_id }}</a>
        @elseif($m->purchase_id)<a href="{{ route('purchases.show', $m->purchase_id) }}" class="text-decoration-none">فاتورة شراء #{{ $m->purchase_id }}</a>@endif
        @if($m->customer)<div class="muted small">{{ $m->customer->name }}</div>@elseif($m->supplier)<div class="muted small">{{ $m->supplier->name }}</div>@endif
      </td>
      <td class="muted">{{ $m->note }}</td>
    </tr>
  @empty
    <tr><td colspan="7" class="text-center muted py-4">لا توجد حركات مطابقة.</td></tr>
  @endforelse
  </tbody>
</table>
</div>
<div class="mt-3">{{ $movements->links('pagination::bootstrap-5') }}</div>
