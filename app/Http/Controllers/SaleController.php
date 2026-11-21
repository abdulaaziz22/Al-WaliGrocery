<?php
namespace App\Http\Controllers;
use App\Models\{Customer, Product, Sale};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function create(Request $r)
    {
        $customers = Customer::where('active', true)->withSum('sales', 'total')->withSum('payments', 'amount')->orderBy('name')->get();
        return view('sales.create', ['customers' => $customers, 'products' => Product::orderBy('name')->get(), 'selected' => $r->customer]);
    }
    public function store(Request $r)
    {
        $d = $r->validate([
            'customer_id' => 'required|exists:customers,id', 'invoice_date' => 'required|date', 'due_date' => 'required|date|after_or_equal:invoice_date',
            'items' => 'required|array|min:1', 'items.*.name' => 'required|string', 'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.qty' => 'required|numeric|min:0.01', 'items.*.price' => 'required|numeric|min:0', 'notes' => 'nullable|string',
        ]);
        $customer = Customer::withSum('sales', 'total')->withSum('payments', 'amount')->findOrFail($d['customer_id']);
        $total = collect($d['items'])->sum(fn ($i) => $i['qty'] * $i['price']);

        if ($customer->credit_limit > 0 && $customer->balance + $total > $customer->credit_limit && ! $r->boolean('force'))
            return back()->withInput()->withErrors(['limit' => 'هذه الفاتورة تتجاوز سقف العميل ('.number_format($customer->credit_limit).'). فعّل خيار "تجاوز السقف" للمتابعة.']);

        $sale = DB::transaction(function () use ($d, $total) {
            $sale = Sale::create(collect($d)->only(['customer_id', 'invoice_date', 'due_date', 'notes'])->all() + ['total' => $total]);
            foreach ($d['items'] as $i) $sale->items()->create($i);
            return $sale;
        });
        return redirect()->route('sales.show', $sale)->with('ok', 'تم تسجيل الفاتورة');
    }

    public function show(Sale $sale)
    {
        $sale->load('items');
        $customer = Customer::withSum('sales', 'total')->withSum('payments', 'amount')->findOrFail($sale->customer_id);
        return view('sales.show', compact('sale', 'customer'));
    }
}
