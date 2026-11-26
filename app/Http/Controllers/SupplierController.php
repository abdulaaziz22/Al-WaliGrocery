<?php
namespace App\Http\Controllers;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    private function rules() {
        return ['name' => 'required|string|max:120', 'phone' => 'nullable|string|max:30', 'address' => 'nullable|string|max:255',
                'credit_limit' => 'required|numeric|min:0', 'default_days' => 'required|integer|min:0|max:365', 'notes' => 'nullable|string'];
    }
    public function index(Request $r)
    {
        $suppliers = Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')
            ->when($r->q, fn ($q) => $q->where('name', 'like', "%{$r->q}%")->orWhere('phone', 'like', "%{$r->q}%"))
            ->orderBy('name')->get();
        return view('suppliers.index', compact('suppliers'));
    }
    public function create() { return view('suppliers.form', ['supplier' => new Supplier(['default_days' => 30])]); }
    public function store(Request $r)
    {
        $c = Supplier::create($r->validate($this->rules()) + ['active' => true]);
        return redirect()->route('suppliers.show', $c)->with('ok', 'تمت إضافة المورد');
    }
    public function show(Supplier $supplier)
    {
        $rows = collect();
        foreach ($supplier->purchases()->with('items')->get() as $s)
            $rows->push(['date' => $s->invoice_date, 'type' => 'purchase', 'purchase' => $s->id, 'text' => 'فاتورة شراء #'.$s->id.($s->payment_type === 'cash' ? ' (نقدي)' : '').' — '.$s->items->pluck('name')->join('، '), 'debit' => $s->total, 'credit' => 0, 'due' => $s->payment_type === 'cash' ? null : $s->due_date]);
        foreach ($supplier->payments as $p)
            $rows->push(['date' => $p->paid_at, 'type' => 'pay', 'payment' => $p->id, 'text' => 'دفعة ('.$p->method.')'.($p->note ? ' — '.$p->note : ''), 'debit' => 0, 'credit' => $p->amount, 'due' => null]);
        $run = 0;
        $rows = $rows->sortBy(fn ($r) => $r['date']->timestamp)->values()->map(function ($r) use (&$run) {
            $run += $r['debit'] - $r['credit']; $r['balance'] = $run; return $r;
        });
        return view('suppliers.show', compact('supplier', 'rows'));
    }
    public function edit(Supplier $supplier) { return view('suppliers.form', compact('supplier')); }
    public function update(Request $r, Supplier $supplier)
    {
        $supplier->update($r->validate($this->rules()) + ['active' => $r->boolean('active')]);
        return redirect()->route('suppliers.show', $supplier)->with('ok', 'تم حفظ التعديلات');
    }
}
