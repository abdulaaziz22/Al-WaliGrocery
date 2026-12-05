<div class="d-flex flex-wrap gap-2 mb-3 noprint align-items-center">
  <div class="btn-group" role="group" aria-label="حجم الطباعة">
    <input type="radio" class="btn-check" name="psize" id="ps_a4" value="a4" checked><label class="btn btn-outline-dark" for="ps_a4">A4</label>
    <input type="radio" class="btn-check" name="psize" id="ps_80" value="80"><label class="btn btn-outline-dark" for="ps_80">إيصال 80mm</label>
    <input type="radio" class="btn-check" name="psize" id="ps_58" value="58"><label class="btn btn-outline-dark" for="ps_58">إيصال 58mm</label>
  </div>
  <button type="button" class="btn btn-main" id="pbPrint">طباعة</button>
  <button type="button" class="btn btn-outline-dark" id="pbShare">مشاركة PDF</button>
  <a href="#" class="btn btn-outline-secondary" id="pbDl">تحميل PDF</a>
</div>
<script>
(() => {
  const base = "{{ route('print.show', ['type' => $type, 'id' => $id]) }}", prefix = '{{ $name }}-{{ $id }}';
  const radios = document.querySelectorAll('input[name=psize]');
  try { const s = localStorage.getItem('psize'), r = s && document.querySelector('input[name=psize][value="' + s + '"]'); if (r) r.checked = true; } catch (e) {}
  const size = () => document.querySelector('input[name=psize]:checked').value;
  const url = (fmt, dl) => base + '?size=' + size() + '&format=' + fmt + (dl ? '&dl=1' : '');
  // نجهّز ملف PDF للحجم المختار مسبقاً ليكون زر المشاركة فورياً
  const cache = {};
  const blobFor = s => cache[s] || (cache[s] = fetch(url('pdf'), { credentials: 'same-origin' })
    .then(r => { if (!r.ok) throw new Error(r.status); return r.blob(); }).catch(e => { delete cache[s]; throw e; }));
  radios.forEach(r => r.addEventListener('change', () => { try { localStorage.setItem('psize', size()); } catch (e) {} blobFor(size()).catch(() => {}); }));
  window.addEventListener('load', () => blobFor(size()).catch(() => {}));

  document.getElementById('pbPrint').onclick = () => window.open(url('html'), '_blank');
  document.getElementById('pbDl').onclick = e => { e.preventDefault(); location.href = url('pdf', true); };
  const btn = document.getElementById('pbShare');
  btn.onclick = async () => {
    const t = btn.textContent, s = size(); btn.disabled = true; btn.textContent = 'جارٍ التجهيز…';
    try {
      const blob = await blobFor(s), name = prefix + (s === 'a4' ? '' : '-' + s + 'mm') + '.pdf', file = new File([blob], name, { type: 'application/pdf' });
      if (navigator.canShare && navigator.canShare({ files: [file] })) {
        try { await navigator.share({ files: [file], title: name }); }
        catch (e) { if (e.name === 'NotAllowedError') location.href = url('pdf', true); else throw e; }
      } else location.href = url('pdf', true);
    } catch (e) { if (e.name !== 'AbortError') alert('تعذّر إنشاء ملف PDF. جرّب زر تحميل PDF.'); }
    finally { btn.disabled = false; btn.textContent = t; }
  };
})();
</script>
