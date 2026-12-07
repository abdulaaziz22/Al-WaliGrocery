<?php
namespace App\Http\Controllers;
use App\Models\{Customer, Payment, Purchase, Sale, Setting, Supplier, SupplierPayment};
use App\Services\Pdf;
use Illuminate\Http\Request;

// طباعة المستندات بحجمين: A4 أو إيصال صغير (80mm / 58mm)، كصفحة طباعة أو PDF
class PrintController extends Controller
{
    public function show(Request $r, string $type, int $id)
    {
        if (in_array($type, ['purchases', 'supplier-payments'])) abort_unless($r->user()->hasPerm('purchases'), 403, 'ليست لديك صلاحية لهذا المستند.');
        $d = match ($type) {
            'sales' => $this->sale($id), 'quotes' => $this->quote($id), 'purchases' => $this->purchase($id),
            'payments' => $this->payment($id), 'supplier-payments' => $this->supplierPayment($id),
            default => abort(404),
        };
        $size = in_array($r->size, ['80', '58']) ? (int) $r->size : 0;       // 0 = A4
        $view = $size ? 'print.receipt' : 'print.a4';
        $data = ['d' => $d, 'store' => Setting::store(), 'w' => $size ?: 80];

        if ($r->format !== 'pdf') return view($view, $data + ['web' => true]);

        $html = view($view, $data + ['web' => false])->render();
        $name = $d['file'].'-'.$d['no'].($size ? '-'.$size.'mm' : '');
        if (! $size) return Pdf::response($html, $name, $r->boolean('dl'));
        $h = (int) min(1200, 110 + count($d['items']) * 14 + ($d['notes'] ? 14 : 0) + count($d['extras']) * 7 + count($d['store_lines'] ?? []) * 4);
        return Pdf::response($html, $name, $r->boolean('dl'), [$size, $h], 3);
    }

    private function cur(): string { return \App\Models\Setting::currency(); }

    private function sale(int $id): array
    {
        $s = Sale::withoutGlobalScopes()->with(['items.product', 'user'])->findOrFail($id);
        $c = $s->customer_id ? Customer::withSum('sales', 'total')->withSum('payments', 'amount')->find($s->customer_id) : null;
        $cash = $s->payment_type === 'cash';
        return [
            'file' => 'invoice', 'title' => 'فاتورة بيع', 'badge' => $cash ? 'نقدي' : 'آجل', 'no' => $s->id, 'date' => $s->invoice_date->format('Y-m-d'),
            'party_label' => 'العميل', 'party' => ['name' => $c?->name ?? ($s->customer_name ?: ($s->document_type === 'quote' ? '—' : 'بيع نقدي')), 'phone' => $c?->phone, 'address' => $c?->address],
            'meta' => array_values(array_filter([
                ($cash || $s->document_type === 'quote') ? null : ['label' => 'تاريخ الاستحقاق', 'value' => $s->due_date->format('Y-m-d')],
                ['label' => 'طريقة الدفع', 'value' => $cash ? 'نقدي' : 'آجل'],
                ['label' => 'البائع', 'value' => $s->user?->name ?? '—'],
            ])),
            'items' => $s->items->map(fn ($it) => ['name' => $it->name, 'barcode' => $it->barcode ?: $it->product?->barcode, 'unit' => $it->unit ?: 'حبة', 'qty' => (float) $it->qty, 'price' => (float) $it->price, 'amount' => (float) $it->line_total])->all(),
            'subtotal' => (float) $s->total + (float) $s->discount, 'total' => (float) $s->total, 'amount_label' => 'الإجمالي بعد الخصم',
            'extras' => array_values(array_filter(array_merge(
                $s->discount > 0 ? [['label' => 'الخصم', 'value' => number_format($s->discount, 2).' '.$this->cur()]] : [],
                ($c && ! $cash) ? [['label' => 'رصيد العميل الحالي', 'value' => number_format($c->balance, 2).' '.$this->cur()]] : []
            ))),
            'notes' => $s->notes, 'void' => $s->voided_at ? ['reason' => $s->void_reason] : null, 'sign' => ['البائع', 'المستلم'],
        ];
    }

    private function quote(int $id): array
    {
        $d = $this->sale($id);
        $d['file'] = 'quotation'; $d['title'] = 'عرض سعر'; $d['badge'] = null;
        $d['meta'] = array_values(array_filter(array_map(fn ($m) => $m['label'] === 'طريقة الدفع' ? null : $m, $d['meta'])));
        $d['amount_label'] = 'إجمالي عرض السعر';
        $d['extras'] = array_values(array_filter($d['extras'], fn ($x) => $x['label'] === 'الخصم'));
        $d['sign'] = ['المُعدّ', 'العميل'];
        return $d;
    }

    private function purchase(int $id): array
    {
        $p = Purchase::withoutGlobalScopes()->with(['items.product', 'user'])->findOrFail($id);
        $s = $p->supplier_id ? Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')->find($p->supplier_id) : null;
        $cash = $p->payment_type === 'cash';
        return [
            'file' => 'purchase', 'title' => 'فاتورة شراء', 'badge' => $cash ? 'نقدي' : 'آجل', 'no' => $p->id, 'date' => $p->invoice_date->format('Y-m-d'),
            'party_label' => 'المورد', 'party' => ['name' => $s?->name ?? ($p->supplier_name ?: 'شراء نقدي'), 'phone' => $s?->phone, 'address' => $s?->address],
            'meta' => array_values(array_filter([
                $cash ? null : ['label' => 'تاريخ الاستحقاق', 'value' => $p->due_date->format('Y-m-d')],
                ['label' => 'طريقة الدفع', 'value' => $cash ? 'نقدي' : 'آجل'],
                $p->ref_no ? ['label' => 'رقم فاتورة المورد', 'value' => $p->ref_no] : null,
                ['label' => 'المسجِّل', 'value' => $p->user?->name ?? '—'],
            ])),
            'items' => $p->items->map(fn ($it) => ['name' => $it->name, 'barcode' => $it->barcode ?: $it->product?->barcode, 'unit' => $it->unit ?: 'حبة', 'qty' => (float) $it->qty, 'price' => (float) $it->cost, 'amount' => (float) $it->line_total])->all(),
            'subtotal' => (float) $p->total, 'total' => (float) $p->total, 'amount_label' => 'إجمالي الفاتورة',
            'extras' => ($s && ! $cash) ? [['label' => 'المستحق للمورد حالياً', 'value' => number_format($s->balance, 2).' '.$this->cur()]] : [],
            'notes' => $p->notes, 'void' => $p->voided_at ? ['reason' => $p->void_reason] : null, 'sign' => ['المسجِّل', 'المورد'],
        ];
    }

    private function payment(int $id): array
    {
        $pay = Payment::withoutGlobalScopes()->with('user')->findOrFail($id);
        $x = app(PaymentController::class)->data($pay);
        $c = $x['party'];
        return [
            'file' => 'receipt', 'title' => 'سند قبض', 'badge' => null, 'no' => $pay->id, 'date' => $pay->paid_at->format('Y-m-d'),
            'party_label' => 'العميل', 'party' => ['name' => $c->name, 'phone' => $c->phone, 'address' => $c->address],
            'meta' => [['label' => 'طريقة الدفع', 'value' => $pay->method], ['label' => 'المستلم', 'value' => $pay->user?->name ?? '—']],
            'items' => [], 'total' => (float) $pay->amount, 'amount_label' => 'المبلغ المستلم',
            'extras' => [['label' => 'الرصيد بعد هذه الدفعة', 'value' => number_format($x['balanceAfter'], 2).' '.$this->cur()]],
            'notes' => $pay->note, 'void' => $pay->voided_at ? ['reason' => $pay->void_reason] : null, 'sign' => ['المستلم', 'العميل'],
        ];
    }

    private function supplierPayment(int $id): array
    {
        $pay = SupplierPayment::withoutGlobalScopes()->with('user')->findOrFail($id);
        $x = app(SupplierPaymentController::class)->data($pay);
        $s = $x['party'];
        return [
            'file' => 'voucher', 'title' => 'سند صرف', 'badge' => null, 'no' => $pay->id, 'date' => $pay->paid_at->format('Y-m-d'),
            'party_label' => 'المورد', 'party' => ['name' => $s->name, 'phone' => $s->phone, 'address' => $s->address],
            'meta' => [['label' => 'طريقة الدفع', 'value' => $pay->method], ['label' => 'سجّله', 'value' => $pay->user?->name ?? '—']],
            'items' => [], 'total' => (float) $pay->amount, 'amount_label' => 'المبلغ المصروف',
            'extras' => [['label' => 'المتبقي للمورد بعد هذه الدفعة', 'value' => number_format($x['balanceAfter'], 2).' '.$this->cur()]],
            'notes' => $pay->note, 'void' => $pay->voided_at ? ['reason' => $pay->void_reason] : null, 'sign' => ['المُسلِّم', 'المورد'],
        ];
    }
}
