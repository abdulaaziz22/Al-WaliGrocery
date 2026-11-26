<?php
namespace App\Http\Controllers;
use App\Models\{Customer, Product, StockMovement, Supplier};
use App\Services\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function index(Request $r)
    {
        $q = StockMovement::query()
            ->when($r->q, fn ($x) => $x->where('product_name', 'like', "%{$r->q}%"))
            ->when($r->type, fn ($x) => $x->where('type', $r->type))
            ->when($r->from, fn ($x) => $x->whereDate('moved_at', '>=', $r->from))
            ->when($r->to, fn ($x) => $x->whereDate('moved_at', '<=', $r->to));
        $in = (clone $q)->where('qty', '>', 0)->sum('qty');
        $out = abs((clone $q)->where('qty', '<', 0)->sum('qty'));
        $movements = $q->with(['customer', 'supplier'])->orderByDesc('moved_at')->orderByDesc('id')->paginate(50)->withQueryString();
        return view('stock.index', compact('movements', 'in', 'out'));
    }

    public function product(Product $product)
    {
        $base = StockMovement::where('product_id', $product->id);
        $movements = (clone $base)->with(['customer', 'supplier'])->orderByDesc('id')->paginate(100);
        $totals = (clone $base)->select('type', DB::raw('sum(qty) as total'))->groupBy('type')->pluck('total', 'type');
        return view('stock.product', compact('product', 'movements', 'totals'));
    }

    public function create(Request $r)
    {
        return view('stock.create', [
            'products' => Product::orderBy('name')->get(), 'customers' => Customer::orderBy('name')->get(), 'suppliers' => Supplier::orderBy('name')->get(),
            'prefill' => $r->product ? Product::find($r->product) : null, 'type' => $r->type,
        ]);
    }

    // الحركات اليدوية: إرجاع من العميل، إرجاع للمورد، تلف أو فقدان
    public function store(Request $r)
    {
        $d = $r->validate([
            'type' => 'required|in:customer_return,supplier_return,damage', 'product' => 'required|string', 'qty' => 'required|numeric|min:0.01',
            'moved_at' => 'required|date', 'customer_id' => 'nullable|exists:customers,id', 'supplier_id' => 'nullable|exists:suppliers,id',
            'note' => 'nullable|string|max:255',
        ]);
        $key = trim($d['product']);
        $p = Product::where('name', $key)->orWhere('barcode', $key)->first();
        if (! $p) return back()->withInput()->withErrors(['product' => 'الصنف غير موجود في قائمة البضاعة. اخترته من القائمة المقترحة.']);

        if (StockMovement::TYPES[$d['type']]['sign'] < 0 && $d['qty'] > (float) $p->qty)
            return back()->withInput()->withErrors(['qty' => 'المتوفر من هذا الصنف '.(float) $p->qty.' فقط، ولا يمكن إخراج كمية أكبر.']);

        Stock::move($p, $d['type'], $d['qty'], [
            'unit_cost' => $p->cost, 'moved_at' => $d['moved_at'], 'note' => $d['note'] ?? null,
            'customer_id' => $d['type'] === 'customer_return' ? ($d['customer_id'] ?? null) : null,
            'supplier_id' => $d['type'] === 'supplier_return' ? ($d['supplier_id'] ?? null) : null,
        ]);
        return redirect()->route('stock.product', $p)->with('ok', 'تم تسجيل الحركة');
    }
}
