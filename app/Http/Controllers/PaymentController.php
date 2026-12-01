<?php
namespace App\Http\Controllers;
use App\Models\{Customer, Payment};
use App\Services\{Cashbox, Pdf, Reverse};
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function create(Request $r)
    {
        $customers = Customer::withSum('sales', 'total')->withSum('payments', 'amount')->orderBy('name')->get();
        return view('payments.create', ['customers' => $customers, 'selected' => $r->customer]);
    }
    public function store(Request $r)
    {
        $d = $r->validate(['customer_id' => 'required|exists:customers,id', 'paid_at' => 'required|date', 'amount' => 'required|numeric|min:0.01',
                           'method' => 'required|string|max:40', 'note' => 'nullable|string|max:255']);
        $payment = Payment::create($d);
        if ($payment->method === 'نقداً')
            Cashbox::record('customer_payment', $payment->amount, ['payment_id' => $payment->id, 'date' => $payment->paid_at, 'party_name' => $payment->customer->name, 'note' => $payment->note]);
        return redirect()->route('payments.show', $payment)->with('ok', 'تم تسجيل الدفعة');
    }

    public function show(Payment $payment) { return view('payments.show', $this->data($payment)); }

    public function pdf(Payment $payment)
    {
        return Pdf::response(view('payments.pdf', $this->data($payment))->render(), 'receipt-'.$payment->id, request()->boolean('dl'));
    }

    // الرصيد بعد هذه الدفعة (حتى تاريخها): مبيعات حتى التاريخ - دفعات حتى هذه الدفعة
    private function data(Payment $payment): array
    {
        $c = $payment->customer; $day = $payment->paid_at->toDateString();
        $sales = $c->sales()->whereDate('invoice_date', '<=', $day)->sum('total');
        $paid = $c->payments()->where(function ($q) use ($day, $payment) {
            $q->whereDate('paid_at', '<', $day)->orWhere(fn ($w) => $w->whereDate('paid_at', $day)->where('id', '<=', $payment->id));
        })->sum('amount');
        return ['payment' => $payment, 'party' => $c, 'balanceAfter' => $sales - $paid];
    }

    public function edit(Payment $payment)
    {
        abort_if($payment->isVoided(), 403, 'السند ملغى ولا يمكن تعديله.');
        return view('payments.edit', ['payment' => $payment, 'party' => $payment->customer]);
    }

    // التعديل: نعكس قيد الصندوق القديم (إن كان نقدياً) ثم نسجّل الجديد
    public function update(Request $r, Payment $payment)
    {
        abort_if($payment->isVoided(), 403, 'السند ملغى ولا يمكن تعديله.');
        $d = $r->validate(['paid_at' => 'required|date', 'amount' => 'required|numeric|min:0.01', 'method' => 'required|string|max:40', 'note' => 'nullable|string|max:255']);
        DB::transaction(function () use ($payment, $d) {
            Reverse::cash('payment_id', $payment->id, 'تعديل سند قبض #'.$payment->id);
            $payment->update($d);
            $payment->forceFill(['edited_at' => now(), 'edited_by' => auth()->id()])->save();
            if ($payment->method === 'نقداً')
                Cashbox::record('customer_payment', $payment->amount, ['payment_id' => $payment->id, 'date' => $payment->paid_at, 'party_name' => $payment->customer->name, 'note' => $payment->note]);
        });
        return redirect()->route('payments.show', $payment)->with('ok', 'تم تعديل السند');
    }

    public function void(Request $r, Payment $payment)
    {
        abort_if($payment->isVoided(), 403, 'السند ملغى مسبقاً.');
        $reason = $r->validate(['reason' => 'nullable|string|max:255'])['reason'] ?? null;
        DB::transaction(function () use ($payment, $reason) {
            Reverse::cash('payment_id', $payment->id, 'إلغاء سند قبض #'.$payment->id);
            $payment->forceFill(['voided_at' => now(), 'void_reason' => $reason, 'voided_by' => auth()->id()])->save();
        });
        return redirect()->route('payments.show', $payment)->with('ok', 'تم إلغاء السند وعكس أثره على حساب العميل والصندوق');
    }
}
