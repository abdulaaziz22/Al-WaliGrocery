@php $u = auth()->user(); $canEdit = $u->hasPerm('edit', $module); $canVoid = $u->hasPerm('void', $module); @endphp
<style>.void-banner{border:2px solid var(--bad);color:var(--bad);border-radius:8px;padding:.75rem 1rem;font-weight:600;margin-bottom:1rem}</style>
@if($doc->isVoided())
  <div class="void-banner">مستند ملغى — {{ $doc->voided_at->format('Y-m-d H:i') }}@if($doc->voider) — بواسطة {{ $doc->voider->name }}@endif @if($doc->void_reason) — السبب: {{ $doc->void_reason }}@endif</div>
@else
  @if($doc->user || $doc->edited_at)
    <div class="muted small mb-2 noprint">@if($doc->user)سجّلها: {{ $doc->user->name }}@endif @if($doc->edited_at) — عُدّل {{ $doc->edited_at->format('Y-m-d H:i') }}@if($doc->editor) بواسطة {{ $doc->editor->name }}@endif @endif</div>
  @endif
  @if($canEdit || $canVoid)
  <div class="d-flex flex-wrap gap-2 mb-3 noprint">
    @if($canEdit)<a href="{{ $editRoute }}" class="btn btn-outline-secondary">تعديل</a>@endif
    @if($canVoid)
    <form method="post" action="{{ $voidRoute }}" class="d-flex flex-wrap gap-2" onsubmit="return confirm('{{ $confirm }}')">
      @csrf
      <input name="reason" class="form-control" style="width:230px" placeholder="سبب الإلغاء (اختياري)">
      <button class="btn btn-outline-danger">إلغاء {{ $what }}</button>
    </form>
    @endif
  </div>
  @endif
@endif
