<?php
namespace App\Http\Controllers;
use App\Models\{Supplier, Product, Purchase};
use App\Services\{Cashbox, Reverse, Stock};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    private const HEADER = ['supplier_id', 'supplier_name', 'invoice_date', 'due_date', 'ref_no', 'notes', 'payment_type'];

    private function suppliers(?Purchase $edit = null)
    {
        return Supplier::where(fn ($q) => $q->where('active', true)->when($edit?->supplier_id, fn ($x) => $x->orWhere('id', $edit->supplier_id)))
            ->withSum('purchases', 'total')->withSum('payments', 'amount')->orderBy('name')->get();
    }

    public function create(Request $r)
    {
        return view('purchases.create', ['suppliers' => $this->suppliers(), 'products' => Product::orderBy('name')->get(), 'selected' => $r->supplier, 'edit' => null]);
    }

    public function edit(Purchase $purchase)
    {
        abort_if($purchase->isVoided(), 403, 'الفاتورة ملغاة ولا يمكن تعديلها.');
        $purchase->load('items.product');
        return view('purchases.create', ['suppliers' => $this->suppliers($purchase), 'products' => Product::orderBy('name')->get(), 'selected' => null, 'edit' => $purchase]);
    }

    private function parse(Request $r, ?Purchase $editing = null): array
    {
        $d = $r->validate([
            'supplier_id' => 'required_if:payment_type,credit|nullable|exists:suppliers,id', 'supplier_name' => 'nullable|string|max:120', 'invoice_date' => 'required|date', 'due_date' => 'required|date|after_or_equal:invoice_date',
            'ref_no' => 'nullable|string|max:60', 'notes' => 'nullable|string', 'payment_type' => 'required|in:credit,cash',
            'items' => 'required|array|min:1', 'items.*.name' => 'required|string', 'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.unit' => 'nullable|string|max:30', 'items.*.unit_factor' => 'nullable|numeric|min:0.01', 'items.*.qty' => 'required|numeric|min:0.01', 'items.*.price' => 'required|numeric|min:0', 'items.*.amount' => 'nullable|numeric|min:0',
        ]);
        $d += ['supplier_id' => null, 'supplier_name' => null];   // الحقول غير المرسلة (شراء نقدي) تصبح فارغة
        $supplier = $d['supplier_id'] ? Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')->findOrFail($d['supplier_id']) : null;
        foreach ($d['items'] as &$it) { $it['unit'] = $it['unit'] ?? 'حبة'; $it['unit_factor'] = (float) ($it['unit_factor'] ?? 1); $it['amount'] = round(isset($it['amount']) ? (float) $it['amount'] : $it['qty'] * $it['price'], 2); }
        unset($it);
        foreach ($d['items'] as $it)                    // المبلغ المُدخل يجب أن يقارب الكمية × السعر
            if (abs($it['amount'] - $it['qty'] * $it['price']) > $it['price'] * 0.006 + 0.02)
                return [null, null, back()->withInput()->withErrors(['items' => 'مبلغ الصنف «'.$it['name'].'» لا يطابق الكمية × السعر.'])];
        $total = collect($d['items'])->sum('amount');
        if ($d['payment_type'] === 'cash') {            // الشراء النقدي: يُصرف من الصندوق ولا يُنسب لحساب مورد
            $d['due_date'] = $d['invoice_date']; $d['supplier_id'] = null;
        } else $d['supplier_name'] = null;

        if ($supplier && $d['payment_type'] === 'credit' && $supplier->credit_limit > 0 && ! $r->boolean('force')) {
            $own = ($editing && $editing->payment_type === 'credit' && $editing->supplier_id == $supplier->id) ? $editing->total : 0;
            if ($supplier->balance - $own + $total > $supplier->credit_limit)
                return [null, null, back()->withInput()->withErrors(['limit' => 'هذه الفاتورة تتجاوز سقف المورد ('.number_format($supplier->credit_limit).'). فعّل خيار "تجاوز السقف" للمتابعة.'])];
        }
        return [$d, $total, null];
    }

    private function applyEffects(Purchase $purchase, array $d): void
    {
        foreach ($d['items'] as $i) {
            $name = trim($i['name']);
            $p = (! empty($i['product_id']) ? Product::find($i['product_id']) : null) ?? Product::firstOrNew(['name' => $name]);
            $oldQty = max(0, (float) $p->qty); $oldCost = (float) $p->cost;
            $newQty = $oldQty + $i['qty'];
            // الكلفة = متوسط مرجّح بين المخزون الحالي والكمية المشتراة
            $baseQty = $i['qty'] * $i['unit_factor']; $baseCost = $baseQty > 0 ? $i['amount'] / $baseQty : $i['price'];
            $p->cost = ($oldQty + $baseQty) > 0 ? round(($oldQty * $oldCost + $i['amount']) / ($oldQty + $baseQty), 2) : $baseCost;
            if (! $p->exists) $p->qty = 0;
            if (! $p->exists) { $p->unit = 'قطعة'; $p->price = $i['price']; }
            elseif ($p->price <= 0) $p->price = $i['price'];
            $p->save();
            Stock::move($p, 'purchase', $baseQty, ['purchase_id' => $purchase->id, 'supplier_id' => $purchase->supplier_id, 'unit_cost' => $baseCost,
                                                    'moved_at' => $purchase->invoice_date, 'note' => 'فاتورة شراء #'.$purchase->id]);
            $purchase->items()->create(['product_id' => $p->id, 'name' => $name, 'barcode' => $p->barcode, 'unit' => $i['unit'], 'unit_factor' => $i['unit_factor'], 'qty' => $i['qty'], 'amount' => $i['amount'], 'cost' => $i['price']]);
        }
        if ($purchase->payment_type === 'cash' && $purchase->total > 0)
            Cashbox::record('cash_purchase', $purchase->total, ['purchase_id' => $purchase->id, 'date' => $purchase->invoice_date,
                                                                'party_name' => $purchase->supplier_name, 'note' => 'فاتورة شراء نقدي #'.$purchase->id]);
    }

    public function store(Request $r)
    {
        [$d, $total, $err] = $this->parse($r);
        if ($err) return $err;
        $purchase = DB::transaction(function () use ($d, $total) {
            $purchase = Purchase::create(collect($d)->only(self::HEADER)->all() + ['total' => $total]);
            $this->applyEffects($purchase, $d);
            return $purchase;
        });
        return redirect()->route('purchases.show', $purchase)->with('ok', ($purchase->payment_type === 'cash' ? 'تم تسجيل الشراء النقدي من الصندوق' : 'تم تسجيل فاتورة الشراء').' وإضافة الكميات للمخزون');
    }

    public function update(Request $r, Purchase $purchase)
    {
        abort_if($purchase->isVoided(), 403, 'الفاتورة ملغاة ولا يمكن تعديلها.');
        [$d, $total, $err] = $this->parse($r, $purchase);
        if ($err) return $err;
        DB::transaction(function () use ($purchase, $d, $total) {
            Reverse::stock('purchase_id', $purchase->id, 'تعديل فاتورة شراء #'.$purchase->id);
            Reverse::cash('purchase_id', $purchase->id, 'تعديل فاتورة شراء #'.$purchase->id);
            $purchase->items()->delete();
            $purchase->update(collect($d)->only(self::HEADER)->all() + ['total' => $total]);
            $purchase->forceFill(['edited_at' => now(), 'edited_by' => auth()->id()])->save();
            $this->applyEffects($purchase->refresh(), $d);
        });
        return redirect()->route('purchases.show', $purchase)->with('ok', 'تم تعديل فاتورة الشراء');
    }

    public function void(Request $r, Purchase $purchase)
    {
        abort_if($purchase->isVoided(), 403, 'الفاتورة ملغاة مسبقاً.');
        $reason = $r->validate(['reason' => 'nullable|string|max:255'])['reason'] ?? null;
        DB::transaction(function () use ($purchase, $reason) {
            Reverse::stock('purchase_id', $purchase->id, 'إلغاء فاتورة شراء #'.$purchase->id);
            Reverse::cash('purchase_id', $purchase->id, 'إلغاء فاتورة شراء #'.$purchase->id);
            $purchase->forceFill(['voided_at' => now(), 'void_reason' => $reason, 'voided_by' => auth()->id()])->save();
        });
        return redirect()->route('purchases.show', $purchase)->with('ok', 'تم إلغاء الفاتورة وعكس أثرها على المخزون والحساب والصندوق');
    }

    public function show(Purchase $purchase)
    {
        $purchase->load('items.product');
        $supplier = $purchase->supplier_id ? Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')->find($purchase->supplier_id) : null;
        return view('purchases.show', compact('purchase', 'supplier'));
    }

    public function pdf(Purchase $purchase)
    {
        $purchase->load('items.product');
        $supplier = $purchase->supplier_id ? Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')->find($purchase->supplier_id) : null;
        $html = view('purchases.pdf', ['purchase' => $purchase, 'supplier' => $supplier])->render();

        \Illuminate\Support\Facades\File::ensureDirectoryExists(storage_path('app/mpdf'));
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8', 'format' => 'A4', 'default_font' => 'dejavusans',
            'margin_top' => 14, 'margin_bottom' => 14, 'margin_left' => 14, 'margin_right' => 14,
            'tempDir' => storage_path('app/mpdf'),
        ]);
        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle('purchase-'.$purchase->id);
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => (request()->boolean('dl') ? 'attachment' : 'inline').'; filename="purchase-'.$purchase->id.'.pdf"',
        ]);
    }
}
