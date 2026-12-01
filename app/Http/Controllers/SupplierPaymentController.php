<?php
namespace App\Http\Controllers;
use App\Models\{Supplier, SupplierPayment};
use App\Services\{Cashbox, Pdf, Reverse};
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class SupplierPaymentController extends Controller
{
    public function create(Request $r)
    {
        $suppliers = Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')->orderBy('name')->get();
        return view('supplier-payments.create', ['suppliers' => $suppliers, 'selected' => $r->supplier]);
    }
    public function store(Request $r)
    {
        $d = $r->validate(['supplier_id' => 'required|exists:suppliers,id', 'paid_at' => 'required|date', 'amount' => 'required|numeric|min:0.01',
                           'method' => 'required|string|max:40', 'note' => 'nullable|string|max:255']);
        $payment = SupplierPayment::create($d);
        if ($payment->method === 'نقداً')
            Cashbox::record('supplier_payment', $payment->amount, ['supplier_payment_id' => $payment->id, 'date' => $payment->paid_at, 'party_name' => $payment->supplier->name, 'note' => $payment->note]);
        return redirect()->route('supplier-payments.show', $payment)->with('ok', 'تم تسجيل الدفعة للمورد');
    }

    public function show(SupplierPayment $supplierPayment) { return view('supplier-payments.show', $this->data($supplierPayment)); }

    public function pdf(SupplierPayment $supplierPayment)
    {
        return Pdf::response(view('supplier-payments.pdf', $this->data($supplierPayment))->render(), 'voucher-'.$supplierPayment->id, request()->boolean('dl'));
    }

    // المتبقي للمورد بعد هذه الدفعة (حتى تاريخها)
    private function data(SupplierPayment $payment): array
    {
        $s = $payment->supplier; $day = $payment->paid_at->toDateString();
        $purchases = $s->purchases()->whereDate('invoice_date', '<=', $day)->sum('total');
        $paid = $s->payments()->where(function ($q) use ($day, $payment) {
            $q->whereDate('paid_at', '<', $day)->orWhere(fn ($w) => $w->whereDate('paid_at', $day)->where('id', '<=', $payment->id));
        })->sum('amount');
        return ['payment' => $payment, 'party' => $s, 'balanceAfter' => $purchases - $paid];
    }

    public function edit(SupplierPayment $supplierPayment)
    {
        abort_if($supplierPayment->isVoided(), 403, 'السند ملغى ولا يمكن تعديله.');
        return view('supplier-payments.edit', ['payment' => $supplierPayment, 'party' => $supplierPayment->supplier]);
    }

    public function update(Request $r, SupplierPayment $supplierPayment)
    {
        abort_if($supplierPayment->isVoided(), 403, 'السند ملغى ولا يمكن تعديله.');
        $d = $r->validate(['paid_at' => 'required|date', 'amount' => 'required|numeric|min:0.01', 'method' => 'required|string|max:40', 'note' => 'nullable|string|max:255']);
        DB::transaction(function () use ($supplierPayment, $d) {
            Reverse::cash('supplier_payment_id', $supplierPayment->id, 'تعديل سند صرف #'.$supplierPayment->id);
            $supplierPayment->update($d);
            $supplierPayment->forceFill(['edited_at' => now(), 'edited_by' => auth()->id()])->save();
            if ($supplierPayment->method === 'نقداً')
                Cashbox::record('supplier_payment', $supplierPayment->amount, ['supplier_payment_id' => $supplierPayment->id, 'date' => $supplierPayment->paid_at,
                    'party_name' => $supplierPayment->supplier->name, 'note' => $supplierPayment->note]);
        });
        return redirect()->route('supplier-payments.show', $supplierPayment)->with('ok', 'تم تعديل السند');
    }

    public function void(Request $r, SupplierPayment $supplierPayment)
    {
        abort_if($supplierPayment->isVoided(), 403, 'السند ملغى مسبقاً.');
        $reason = $r->validate(['reason' => 'nullable|string|max:255'])['reason'] ?? null;
        DB::transaction(function () use ($supplierPayment, $reason) {
            Reverse::cash('supplier_payment_id', $supplierPayment->id, 'إلغاء سند صرف #'.$supplierPayment->id);
            $supplierPayment->forceFill(['voided_at' => now(), 'void_reason' => $reason, 'voided_by' => auth()->id()])->save();
        });
        return redirect()->route('supplier-payments.show', $supplierPayment)->with('ok', 'تم إلغاء السند وعكس أثره على حساب المورد والصندوق');
    }
}
