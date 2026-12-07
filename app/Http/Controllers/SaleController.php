<?php
namespace App\Http\Controllers;
use App\Models\{Customer, Product, Sale};
use App\Services\{Cashbox, Reverse, Stock};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    private const HEADER = ['customer_id', 'customer_name', 'invoice_date', 'due_date', 'discount', 'notes', 'payment_type'];

    private function customers(?Sale $edit = null)
    {
        return Customer::where(fn ($q) => $q->where('active', true)->when($edit?->customer_id, fn ($x) => $x->orWhere('id', $edit->customer_id)))
            ->withSum('sales', 'total')->withSum('payments', 'amount')->orderBy('name')->get();
    }

    public function create(Request $r)
    {
        $quote = $r->routeIs('quotes.*');
        return view('sales.create', ['customers' => $this->customers(), 'products' => Product::orderBy('name')->get(), 'selected' => $r->customer, 'edit' => null, 'quote' => $quote]);
    }

    public function edit(Sale $sale)
    {
        abort_if($sale->isVoided(), 403, 'الفاتورة ملغاة ولا يمكن تعديلها.');
        $sale->load('items.product');
        $quote = $sale->document_type === 'quote';
        return view('sales.create', ['customers' => $this->customers($sale), 'products' => Product::orderBy('name')->get(), 'selected' => null, 'edit' => $sale, 'quote' => $quote]);
    }

    // يتحقق من البيانات ويحسب الإجمالي: [البيانات، الإجمالي، استجابة خطأ إن وُجدت]
    private function parse(Request $r, ?Sale $editing = null): array
    {
        $quote = $r->routeIs('quotes.*');
        $d = $r->validate([
            'customer_id' => $quote ? 'nullable|exists:customers,id' : 'required_if:payment_type,credit|nullable|exists:customers,id', 'customer_name' => 'nullable|string|max:120', 'invoice_date' => 'required|date', 'due_date' => $quote ? 'nullable|date' : 'required|date|after_or_equal:invoice_date',
            'items' => 'required|array|min:1', 'items.*.name' => 'required|string', 'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.unit' => 'nullable|string|max:30', 'items.*.unit_factor' => 'nullable|numeric|min:0.01', 'items.*.qty' => 'required|numeric|min:0.01', 'items.*.price' => 'required|numeric|min:0', 'items.*.amount' => 'nullable|numeric|min:0', 'discount' => 'nullable|numeric|min:0', 'notes' => 'nullable|string',
            'payment_type' => 'required|in:credit,cash',
        ]);
        $d += ['customer_id' => null, 'customer_name' => null];   // الحقول غير المرسلة (بيع نقدي) تصبح فارغة
        $customer = $d['customer_id'] ? Customer::withSum('sales', 'total')->withSum('payments', 'amount')->findOrFail($d['customer_id']) : null;
        foreach ($d['items'] as &$it) { $it['unit'] = $it['unit'] ?? 'حبة'; $it['unit_factor'] = (float) ($it['unit_factor'] ?? 1); $it['amount'] = round(isset($it['amount']) ? (float) $it['amount'] : $it['qty'] * $it['price'], 2); }
        unset($it);
        foreach ($d['items'] as $it)                    // المبلغ المُدخل يجب أن يقارب الكمية × السعر
            if (abs($it['amount'] - $it['qty'] * $it['price']) > $it['price'] * 0.006 + 0.02)
                return [null, null, back()->withInput()->withErrors(['items' => 'مبلغ الصنف «'.$it['name'].'» لا يطابق الكمية × السعر.'])];
        $subtotal = round(collect($d['items'])->sum('amount'), 2);
        $d['discount'] = round((float) ($d['discount'] ?? 0), 2);
        if ($d['discount'] > $subtotal)
            return [null, null, back()->withInput()->withErrors(['discount' => 'الخصم لا يمكن أن يتجاوز إجمالي البنود.'])];
        $total = round($subtotal - $d['discount'], 2);
        if ($quote) {
            $d['customer_id'] = null; $d['due_date'] = null;
        } elseif ($d['payment_type'] === 'cash') {            // البيع النقدي: يدخل الصندوق ولا يُنسب لحساب عميل
            $d['due_date'] = $d['invoice_date']; $d['customer_id'] = null;
        } else $d['customer_name'] = null;

        if ($customer && $d['payment_type'] === 'credit' && $customer->credit_limit > 0 && ! $r->boolean('force')) {
            // عند التعديل نستبعد قيمة الفاتورة نفسها من الرصيد لأنها محسوبة فيه
            $own = ($editing && $editing->payment_type === 'credit' && $editing->customer_id == $customer->id) ? $editing->total : 0;
            if ($customer->balance - $own + $total > $customer->credit_limit)
                return [null, null, back()->withInput()->withErrors(['limit' => 'هذه الفاتورة تتجاوز سقف العميل ('.number_format($customer->credit_limit).'). فعّل خيار "تجاوز السقف" للمتابعة.'])];
        }
        return [$d, $total, null];
    }

    // أثر الفاتورة: البنود + حركات المخزون + الصندوق (للنقدي)
    private function applyEffects(Sale $sale, array $d): void
    {
        if ($sale->document_type === 'quote') {
            foreach ($d['items'] as $i) $sale->items()->create($i);
            return;
        }
        foreach ($d['items'] as $i) {
            $p = ! empty($i['product_id']) ? Product::find($i['product_id']) : null;
            $sale->items()->create($i + ['barcode' => $p?->barcode]);
            if ($p)
                Stock::move($p, 'sale', $i['qty'] * $i['unit_factor'], ['sale_id' => $sale->id, 'customer_id' => $sale->customer_id, 'unit_cost' => $p->cost,
                                                    'moved_at' => $sale->invoice_date, 'note' => 'فاتورة بيع #'.$sale->id]);
        }
        if ($sale->payment_type === 'cash' && $sale->total > 0)
            Cashbox::record('cash_sale', $sale->total, ['sale_id' => $sale->id, 'date' => $sale->invoice_date,
                                                        'party_name' => $sale->customer_name, 'note' => 'فاتورة بيع نقدي #'.$sale->id]);
    }

    public function store(Request $r)
    {
        $quote = $r->routeIs('quotes.*');
        [$d, $total, $err] = $this->parse($r);
        if ($err) return $err;
        $sale = DB::transaction(function () use ($d, $total, $quote) {
            $sale = Sale::create(collect($d)->only(self::HEADER)->all() + ['total' => $total, 'document_type' => $quote ? 'quote' : 'sale']);
            $this->applyEffects($sale, $d);
            return $sale;
        });
        return redirect()->route($quote ? 'quotes.create' : 'sales.create', ['saved' => $sale->id])->with('ok', ($quote ? 'تم حفظ عرض السعر' : ($sale->payment_type === 'cash' ? 'تم تسجيل البيع النقدي في الصندوق' : 'تم تسجيل الفاتورة')).' — الطباعة اختيارية');
    }

    // التعديل: نعكس أثر النسخة القديمة ثم نطبّق الجديدة (يبقى السجل كاملاً في المخزون والصندوق)
    public function update(Request $r, Sale $sale)
    {
        abort_if($sale->isVoided(), 403, 'الفاتورة ملغاة ولا يمكن تعديلها.');
        [$d, $total, $err] = $this->parse($r, $sale);
        if ($err) return $err;
        DB::transaction(function () use ($sale, $d, $total) {
            Reverse::stock('sale_id', $sale->id, 'تعديل فاتورة بيع #'.$sale->id);
            Reverse::cash('sale_id', $sale->id, 'تعديل فاتورة بيع #'.$sale->id);
            $sale->items()->delete();
            $sale->update(collect($d)->only(self::HEADER)->all() + ['total' => $total]);
            $sale->forceFill(['edited_at' => now(), 'edited_by' => auth()->id()])->save();
            $this->applyEffects($sale->refresh(), $d);
        });
        return redirect()->route($sale->document_type === 'quote' ? 'quotes.create' : 'sales.create', ['saved' => $sale->id])->with('ok', ($sale->document_type === 'quote' ? 'تم تعديل عرض السعر' : 'تم تعديل الفاتورة').' — الطباعة اختيارية');
    }

    public function void(Request $r, Sale $sale)
    {
        abort_if($sale->isVoided(), 403, 'الفاتورة ملغاة مسبقاً.');
        $reason = $r->validate(['reason' => 'nullable|string|max:255'])['reason'] ?? null;
        DB::transaction(function () use ($sale, $reason) {
            Reverse::stock('sale_id', $sale->id, 'إلغاء فاتورة بيع #'.$sale->id);
            Reverse::cash('sale_id', $sale->id, 'إلغاء فاتورة بيع #'.$sale->id);
            $sale->forceFill(['voided_at' => now(), 'void_reason' => $reason, 'voided_by' => auth()->id()])->save();
        });
        return redirect()->route($sale->document_type === 'quote' ? 'quotes.show' : 'sales.show', $sale)->with('ok', $sale->document_type === 'quote' ? 'تم إلغاء عرض السعر' : 'تم إلغاء الفاتورة وعكس أثرها على المخزون والحساب والصندوق');
    }

    public function show(Sale $sale)
    {
        $sale->load('items.product');
        $customer = $sale->customer_id ? Customer::withSum('sales', 'total')->withSum('payments', 'amount')->find($sale->customer_id) : null;
        return view('sales.show', compact('sale', 'customer'))->with('quote', $sale->document_type === 'quote');
    }

    public function convert(Request $r, Sale $sale)
    {
        abort_if($sale->document_type !== 'quote', 404);
        abort_if($sale->isVoided(), 403, 'عرض السعر ملغى ولا يمكن تحويله.');
        $sale->load('items');
        $converted = DB::transaction(function () use ($sale) {
            $d = [
                'customer_id' => null, 'customer_name' => $sale->customer_name,
                'invoice_date' => today()->toDateString(), 'due_date' => today()->toDateString(),
                'discount' => (float) $sale->discount, 'notes' => $sale->notes,
                'payment_type' => 'cash',
                'items' => $sale->items->map(fn ($i) => [
                    'product_id' => $i->product_id, 'name' => $i->name, 'barcode' => $i->barcode,
                    'unit' => $i->unit, 'unit_factor' => (float) $i->unit_factor,
                    'qty' => (float) $i->qty, 'amount' => (float) $i->amount, 'price' => (float) $i->price,
                ])->all(),
            ];
            $invoice = Sale::create(collect($d)->only(self::HEADER)->all() + ['total' => $sale->total, 'document_type' => 'sale']);
            $this->applyEffects($invoice, $d);
            return $invoice;
        });
        return redirect()->route('sales.show', $converted)->with('ok', 'تم تحويل عرض السعر إلى فاتورة بيع نقدية');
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
