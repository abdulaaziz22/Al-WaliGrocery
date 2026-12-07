<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Services\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ProductController extends Controller
{
    public function index(Request $r)
    {
        $products = Product::when($r->q, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$r->q}%")->orWhere('barcode', 'like', "%{$r->q}%")))
            ->when($r->category, fn ($q) => $q->where('category', $r->category))->orderBy('name')->get();
        $categories = Product::whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category');
        return view('products.index', compact('products', 'categories'));
    }

    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:120', 'category' => 'nullable|string|max:80', 'unit' => 'required|string|max:30', 'carton_qty' => 'nullable|numeric|min:0.01', 'carton_price' => 'nullable|numeric|min:0', 'price' => 'required|numeric|min:0',
                           'qty' => 'nullable|numeric|min:0', 'cost' => 'nullable|numeric|min:0',
                           'barcode' => 'nullable|string|max:64|unique:products,barcode'], ['barcode.unique' => 'هذا الباركود مستخدم لصنف آخر']);
        $qty = (float) ($d['qty'] ?? 0); $d['qty'] = 0; $d['cost'] = $d['cost'] ?? 0;
        $p = Product::create($d);
        Stock::adjustTo($p, $qty, ['note' => 'إضافة صنف']);
        return back()->with('ok', 'تمت إضافة الصنف');
    }

    public function edit(Product $product) { return view('products.edit', compact('product')); }

    public function update(Request $r, Product $product)
    {
        $d = $r->validate(['name' => 'required|string|max:120', 'category' => 'nullable|string|max:80', 'unit' => 'required|string|max:30', 'carton_qty' => 'nullable|numeric|min:0.01', 'carton_price' => 'nullable|numeric|min:0', 'qty' => 'required|numeric|min:0',
                           'cost' => 'required|numeric|min:0', 'price' => 'required|numeric|min:0',
                           'barcode' => 'nullable|string|max:64|unique:products,barcode,'.$product->id], ['barcode.unique' => 'هذا الباركود مستخدم لصنف آخر']);
        $newQty = (float) $d['qty']; unset($d['qty']);
        $product->update($d);
        Stock::adjustTo($product, $newQty, ['note' => 'تعديل يدوي']);
        return redirect()->route('products.index')->with('ok', 'تم حفظ تعديلات الصنف');
    }

    public function bulk() { return view('products.bulk'); }

    public function bulkStore(Request $r)
    {
        $r->validate(['rows' => 'required|array', 'margin' => 'nullable|numeric|min:0|max:1000']);
        $margin = (float) $r->input('margin', 0);
        $new = $upd = 0;

        DB::transaction(function () use ($r, $margin, &$new, &$upd) {
            foreach ($r->input('rows') as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') continue;
                $qty = $this->num($row['qty'] ?? 0); $cost = $this->num($row['cost'] ?? 0);
                $total = $this->num($row['total'] ?? 0); $price = $this->num($row['price'] ?? 0);
                if ($cost <= 0 && $total > 0 && $qty > 0) $cost = round($total / $qty, 2);

                $p = Product::firstOrNew(['name' => $name]);
                $isNew = ! $p->exists;
                $unit = trim((string) ($row['unit'] ?? ''));
                $p->unit = $unit !== '' ? $unit : ($p->unit ?: 'قطعة');
                if ($isNew) $p->qty = 0; $p->cost = $cost;
                if ($price > 0) $p->price = $price;
                elseif ($isNew || $p->price <= 0) $p->price = round($cost * (1 + $margin / 100), 2);
                $bc = isset($map['barcode']) ? $this->barcodeVal($row[$map['barcode']] ?? '') : '';
                if ($bc !== '' && ! Product::where('barcode', $bc)->where('id', '!=', $p->id ?? 0)->exists()) $p->barcode = $bc;
                $p->save();
                Stock::adjustTo($p, $qty, ['note' => 'استيراد من إكسل']);
                $isNew ? $new++ : $upd++;
            }
        });
        return redirect()->route('products.index')->with('ok', "تم حفظ البضاعة: $new جديد، $upd محدّث");
    }

    public function destroy(Product $product) { $product->delete(); return back()->with('ok', 'تم حذف الصنف'); }

    // استيراد من إكسل: الصنف | الوحدة | الكمية | الكلفة | الإجمالي
    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv,txt', 'margin' => 'nullable|numeric|min:0|max:1000']);
        $margin = (float) $r->input('margin', 0);

        $rows = IOFactory::load($r->file('file')->getRealPath())->getActiveSheet()->toArray(null, true, false, false);

        $exact = [
            'name'  => ['الصنف', 'اسم الصنف', 'الاصناف', 'البيان', 'المادة', 'اسم المادة'],
            'barcode' => ['الباركود', 'باركود', 'رمز الصنف', 'الرمز'],
            'unit'  => ['الوحدة'],
            'qty'   => ['الكمية'],
            'cost'  => ['الكلفة', 'التكلفة', 'سعر الشراء', 'سعر التكلفة'],
            'total' => ['الاجمالي', 'المجموع', 'القيمة'],
        ];
        // مطابقة جزئية احتياطية (الإجمالي قبل الكلفة حتى لا يُفهم "إجمالي الكلفة" كلفةً)
        $like = ['barcode' => ['باركود'], 'name' => ['صنف', 'بيان', 'مادة'], 'unit' => ['وحد'], 'qty' => ['كمي'], 'total' => ['اجمال', 'مجموع'], 'cost' => ['كلف', 'شراء']];

        $map = []; $heads = []; $start = null;
        foreach (array_slice($rows, 0, 15, true) as $i => $row) {
            $found = []; $names = [];
            foreach ($row as $col => $cell) {
                $c = $this->norm($cell);
                if ($c === '') continue;
                $key = null;
                foreach ($exact as $k => $list)
                    if (in_array($c, array_map([$this, 'norm'], $list), true)) { $key = $k; break; }
                if (! $key)
                    foreach ($like as $k => $list)
                        foreach ($list as $w)
                            if (mb_strpos($c, $this->norm($w)) !== false) { $key = $k; break 2; }
                if ($key && ! isset($found[$key])) { $found[$key] = $col; $names[$key] = trim((string) $cell); }
            }
            if (isset($found['name'])) { $map = $found; $heads = $names; $start = $i + 1; break; }
        }
        if ($start === null)
            return back()->withErrors(['file' => 'لم أجد صف العناوين. تأكد أن الملف فيه عمود باسم "الصنف".']);

        $skipNames = array_map([$this, 'norm'], ['الاجمالي', 'المجموع', 'اجمالي']);
        $new = $upd = $skip = 0;

        DB::transaction(function () use ($rows, $start, $map, $margin, $skipNames, &$new, &$upd, &$skip) {
            foreach (array_slice($rows, $start) as $row) {
                $name = trim((string) ($row[$map['name']] ?? ''));
                if ($name === '' || in_array($this->norm($name), $skipNames, true)) { $skip++; continue; }

                $p = Product::firstOrNew(['name' => $name]);
                $isNew = ! $p->exists;
                $unit = isset($map['unit']) ? trim((string) ($row[$map['unit']] ?? '')) : '';
                $qty   = isset($map['qty'])   ? $this->num($row[$map['qty']] ?? 0)   : (float) ($p->qty ?? 0);
                $cost  = isset($map['cost'])  ? $this->num($row[$map['cost']] ?? 0)  : (float) ($p->cost ?? 0);
                $total = isset($map['total']) ? $this->num($row[$map['total']] ?? 0) : 0;
                if ($cost <= 0 && $total > 0 && $qty > 0) $cost = round($total / $qty, 2);   // الكلفة = الإجمالي ÷ الكمية

                $p->unit = $unit !== '' ? $unit : ($p->unit ?: 'قطعة');
                if ($isNew) $p->qty = 0; $p->cost = $cost;
                if ($isNew || $p->price <= 0) $p->price = round($cost * (1 + $margin / 100), 2);
                $bc = $this->barcodeVal($row['barcode'] ?? '');
                if ($bc !== '' && ! Product::where('barcode', $bc)->where('id', '!=', $p->id ?? 0)->exists()) $p->barcode = $bc;
                $p->save();
                Stock::adjustTo($p, $qty, ['note' => 'إدخال سريع']);
                $isNew ? $new++ : $upd++;
            }
        });

        $note = isset($heads['cost']) ? ' | الكلفة من عمود «'.$heads['cost'].'»'
              : (isset($map['total']) ? ' | لم أجد عمود الكلفة فحُسبت من الإجمالي ÷ الكمية' : ' | تنبيه: لم أجد عمود الكلفة');
        $note .= isset($heads['qty']) ? ' | الكمية من «'.$heads['qty'].'»' : ' | تنبيه: لم أجد عمود الكمية';

        return redirect()->route('products.index')->with('ok', "تم الاستيراد: $new جديد، $upd محدّث، $skip صف متخطّى".$note);
    }

    // الباركود القادم من إكسل قد يكون رقماً عشرياً كبيراً (6.28E+12)، فنعيده نصاً كاملاً
    private function barcodeVal($v): string
    {
        if (is_numeric($v) && ! is_string($v)) return sprintf('%.0f', $v);
        $v = trim((string) $v);
        return preg_match('/^[0-9.]+E\+?[0-9]+$/i', $v) ? sprintf('%.0f', (float) $v) : $v;
    }

    private function norm($s): string
    {
        $s = trim((string) $s);
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0640}]/u', '', $s);      // التشكيل والتطويل
        $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']);
        return mb_strtolower(preg_replace('/\s+/u', ' ', $s));
    }

    private function num($v): float
    {
        if (is_numeric($v)) return (float) $v;
        $v = strtr((string) $v, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','٫'=>'.','٬'=>'',','=>'']);
        return (float) preg_replace('/[^0-9.\-]/', '', $v);
    }
}
