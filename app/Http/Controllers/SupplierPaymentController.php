<?php
namespace App\Http\Controllers;
use App\Models\{Supplier, SupplierPayment};
use App\Services\{Cashbox, Pdf};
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
}
