<style>.void-banner{border:2px solid var(--bad);color:var(--bad);border-radius:8px;padding:.75rem 1rem;font-weight:600;margin-bottom:1rem}</style>
@if($doc->isVoided())
  <div class="void-banner">مستند ملغى — {{ $doc->voided_at->format('Y-m-d H:i') }}@if($doc->void_reason) — السبب: {{ $doc->void_reason }}@endif</div>
@else
  @if($doc->edited_at)<div class="muted small mb-2 noprint">عُدّل بتاريخ {{ $doc->edited_at->format('Y-m-d H:i') }}</div>@endif
  <div class="d-flex flex-wrap gap-2 mb-3 noprint">
    <a href="{{ $editRoute }}" class="btn btn-outline-secondary">تعديل</a>
    <form method="post" action="{{ $voidRoute }}" class="d-flex flex-wrap gap-2" onsubmit="return confirm('{{ $confirm }}')">
      @csrf
      <input name="reason" class="form-control" style="width:230px" placeholder="سبب الإلغاء (اختياري)">
      <button class="btn btn-outline-danger">إلغاء {{ $what }}</button>
    </form>
  </div>
@endif
