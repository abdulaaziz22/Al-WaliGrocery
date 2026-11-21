<?php
namespace App\Http\Controllers;
use App\Models\{Customer, Payment};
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
        Payment::create($d);
        return redirect()->route('customers.show', $d['customer_id'])->with('ok', 'تم تسجيل الدفعة');
    }
}
