<?php
namespace App\Http\Controllers;
use App\Models\{Supplier, Product, Purchase};
use App\Services\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function create(Request $r)
    {
        $suppliers = Supplier::where('active', true)->withSum('purchases', 'total')->withSum('payments', 'amount')->orderBy('name')->get();
        return view('purchases.create', ['suppliers' => $suppliers, 'products' => Product::orderBy('name')->get(), 'selected' => $r->supplier]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'supplier_id' => 'required|exists:suppliers,id', 'invoice_date' => 'required|date', 'due_date' => 'required|date|after_or_equal:invoice_date',
            'ref_no' => 'nullable|string|max:60', 'notes' => 'nullable|string',
            'items' => 'required|array|min:1', 'items.*.name' => 'required|string', 'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.qty' => 'required|numeric|min:0.01', 'items.*.price' => 'required|numeric|min:0',
        ]);
        $supplier = Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')->findOrFail($d['supplier_id']);
        $total = collect($d['items'])->sum(fn ($i) => $i['qty'] * $i['price']);

        if ($supplier->credit_limit > 0 && $supplier->balance + $total > $supplier->credit_limit && ! $r->boolean('force'))
            return back()->withInput()->withErrors(['limit' => 'هذه الفاتورة تتجاوز سقف المورد ('.number_format($supplier->credit_limit).'). فعّل خيار "تجاوز السقف" للمتابعة.']);

        $purchase = DB::transaction(function () use ($d, $total) {
            $purchase = Purchase::create(collect($d)->only(['supplier_id', 'invoice_date', 'due_date', 'ref_no', 'notes'])->all() + ['total' => $total]);
            foreach ($d['items'] as $i) {
                $name = trim($i['name']);
                $p = (! empty($i['product_id']) ? Product::find($i['product_id']) : null) ?? Product::firstOrNew(['name' => $name]);
                $oldQty = max(0, (float) $p->qty); $oldCost = (float) $p->cost;
                $newQty = $oldQty + $i['qty'];
                // الكلفة = متوسط مرجّح بين المخزون الحالي والكمية المشتراة
                $p->cost = $newQty > 0 ? round(($oldQty * $oldCost + $i['qty'] * $i['price']) / $newQty, 2) : $i['price'];
                if (! $p->exists) $p->qty = 0;
                if (! $p->exists) { $p->unit = 'قطعة'; $p->price = $i['price']; }
                elseif ($p->price <= 0) $p->price = $i['price'];
                $p->save();
                Stock::move($p, 'purchase', $i['qty'], ['purchase_id' => $purchase->id, 'supplier_id' => $purchase->supplier_id, 'unit_cost' => $i['price'],
                                                        'moved_at' => $purchase->invoice_date, 'note' => 'فاتورة شراء #'.$purchase->id]);
                $purchase->items()->create(['product_id' => $p->id, 'name' => $name, 'barcode' => $p->barcode, 'qty' => $i['qty'], 'cost' => $i['price']]);
            }
            return $purchase;
        });
        return redirect()->route('purchases.show', $purchase)->with('ok', 'تم تسجيل فاتورة الشراء وإضافة الكميات للمخزون');
    }

    public function show(Purchase $purchase)
    {
        $purchase->load('items.product');
        $supplier = Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')->findOrFail($purchase->supplier_id);
        return view('purchases.show', compact('purchase', 'supplier'));
    }

    public function pdf(Purchase $purchase)
    {
        $purchase->load('items.product');
        $supplier = Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')->findOrFail($purchase->supplier_id);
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
