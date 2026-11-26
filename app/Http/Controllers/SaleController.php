<?php
namespace App\Http\Controllers;
use App\Models\{Customer, Payment, Product, Sale};
use App\Services\{Cashbox, Stock};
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
            'customer_id' => 'required_if:payment_type,credit|nullable|exists:customers,id', 'customer_name' => 'nullable|string|max:120', 'invoice_date' => 'required|date', 'due_date' => 'required|date|after_or_equal:invoice_date',
            'items' => 'required|array|min:1', 'items.*.name' => 'required|string', 'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.qty' => 'required|numeric|min:0.01', 'items.*.price' => 'required|numeric|min:0', 'notes' => 'nullable|string',
            'payment_type' => 'required|in:credit,cash',
        ]);
        $d += ['customer_id' => null, 'customer_name' => null];   // الحقول غير المرسلة (بيع نقدي) تصبح فارغة
        $customer = $d['customer_id'] ? Customer::withSum('sales', 'total')->withSum('payments', 'amount')->findOrFail($d['customer_id']) : null;
        $total = collect($d['items'])->sum(fn ($i) => $i['qty'] * $i['price']);
        if ($d['payment_type'] === 'cash') {            // البيع النقدي: يدخل الصندوق ولا يُنسب لحساب عميل
            $d['due_date'] = $d['invoice_date']; $d['customer_id'] = null;
        } else $d['customer_name'] = null;

        if ($customer && $d['payment_type'] === 'credit' && $customer->credit_limit > 0 && $customer->balance + $total > $customer->credit_limit && ! $r->boolean('force'))
            return back()->withInput()->withErrors(['limit' => 'هذه الفاتورة تتجاوز سقف العميل ('.number_format($customer->credit_limit).'). فعّل خيار "تجاوز السقف" للمتابعة.']);

        $sale = DB::transaction(function () use ($d, $total) {
            $sale = Sale::create(collect($d)->only(['customer_id', 'customer_name', 'invoice_date', 'due_date', 'notes', 'payment_type'])->all() + ['total' => $total]);
            foreach ($d['items'] as $i) {
                $p = ! empty($i['product_id']) ? Product::find($i['product_id']) : null;
                $sale->items()->create($i + ['barcode' => $p?->barcode]);
                if ($p)
                    Stock::move($p, 'sale', $i['qty'], ['sale_id' => $sale->id, 'customer_id' => $sale->customer_id, 'unit_cost' => $p->cost,
                                                        'moved_at' => $sale->invoice_date, 'note' => 'فاتورة بيع #'.$sale->id]);
            }
            if ($sale->payment_type === 'cash' && $sale->total > 0)
                Cashbox::record('cash_sale', $sale->total, ['sale_id' => $sale->id, 'date' => $sale->invoice_date,
                                                            'party_name' => $sale->customer_name, 'note' => 'فاتورة بيع نقدي #'.$sale->id]);
            return $sale;
        });
        return redirect()->route('sales.show', $sale)->with('ok', $sale->payment_type === 'cash' ? 'تم تسجيل البيع النقدي في الصندوق' : 'تم تسجيل الفاتورة');
    }

    public function show(Sale $sale)
    {
        $sale->load('items.product');
        $customer = $sale->customer_id ? Customer::withSum('sales', 'total')->withSum('payments', 'amount')->find($sale->customer_id) : null;
        return view('sales.show', compact('sale', 'customer'));
    }

    public function pdf(Sale $sale)
    {
        $sale->load('items.product');
        $customer = $sale->customer_id ? Customer::withSum('sales', 'total')->withSum('payments', 'amount')->find($sale->customer_id) : null;
        $html = view('sales.pdf', ['sale' => $sale, 'customer' => $customer])->render();

        \Illuminate\Support\Facades\File::ensureDirectoryExists(storage_path('app/mpdf'));
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8', 'format' => 'A4', 'default_font' => 'dejavusans',
            'margin_top' => 14, 'margin_bottom' => 14, 'margin_left' => 14, 'margin_right' => 14,
            'tempDir' => storage_path('app/mpdf'),
        ]);
        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle('invoice-'.$sale->id);
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => (request()->boolean('dl') ? 'attachment' : 'inline').'; filename="invoice-'.$sale->id.'.pdf"',
        ]);
    }
}
