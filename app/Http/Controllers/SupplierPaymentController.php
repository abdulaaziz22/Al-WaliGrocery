<?php
namespace App\Http\Controllers;
use App\Models\{Supplier, SupplierPayment};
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
        SupplierPayment::create($d);
        return redirect()->route('suppliers.show', $d['supplier_id'])->with('ok', 'تم تسجيل الدفعة للمورد');
    }
}
