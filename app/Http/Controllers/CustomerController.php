<?php
namespace App\Http\Controllers;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    private function rules() {
        return ['name' => 'required|string|max:120', 'phone' => 'nullable|string|max:30', 'address' => 'nullable|string|max:255',
                'credit_limit' => 'required|numeric|min:0', 'default_days' => 'required|integer|min:0|max:365', 'notes' => 'nullable|string',
                'due_rule' => 'required|in:month_end,days', 'cutoff_day' => 'nullable|integer|min:1|max:31'];
    }
    public function index(Request $r)
    {
        $customers = Customer::withSum('sales', 'total')->withSum('payments', 'amount')
            ->when($r->q, fn ($q) => $q->where('name', 'like', "%{$r->q}%")->orWhere('phone', 'like', "%{$r->q}%"))
            ->orderBy('name')->get();
        return view('customers.index', compact('customers'));
    }
    public function create() { return view('customers.form', ['customer' => new Customer(['default_days' => 30])]); }
    public function store(Request $r)
    {
        $c = Customer::create($r->validate($this->rules()) + ['active' => true]);
        return redirect()->route('customers.show', $c)->with('ok', 'تمت إضافة العميل');
    }
    public function show(Customer $customer)
    {
        $rows = collect();
        foreach ($customer->sales()->with('items')->get() as $s)
            $rows->push(['date' => $s->invoice_date, 'type' => 'sale', 'sale' => $s->id, 'text' => 'فاتورة #'.$s->id.($s->payment_type === 'cash' ? ' (نقدي)' : '').' — '.$s->items->pluck('name')->join('، '), 'debit' => $s->total, 'credit' => 0, 'due' => $s->payment_type === 'cash' ? null : $s->due_date]);
        foreach ($customer->payments as $p)
            $rows->push(['date' => $p->paid_at, 'type' => 'pay', 'payment' => $p->id, 'text' => 'دفعة ('.$p->method.')'.($p->note ? ' — '.$p->note : ''), 'debit' => 0, 'credit' => $p->amount, 'due' => null]);
        $run = 0;
        $rows = $rows->sortBy(fn ($r) => $r['date']->timestamp)->values()->map(function ($r) use (&$run) {
            $run += $r['debit'] - $r['credit']; $r['balance'] = $run; return $r;
        });
        return view('customers.show', compact('customer', 'rows'));
    }
    public function edit(Customer $customer) { return view('customers.form', compact('customer')); }
    public function update(Request $r, Customer $customer)
    {
        $customer->update($r->validate($this->rules()) + ['active' => $r->boolean('active')]);
        return redirect()->route('customers.show', $customer)->with('ok', 'تم حفظ التعديلات');
    }
}
