<?php
namespace App\Services;
use App\Models\{Product, StockMovement};
use Illuminate\Support\Carbon;

class Stock
{
    // تسجيل حركة وتحديث كمية الصنف في خطوة واحدة (هذه هي النقطة الوحيدة التي تغيّر الكمية)
    public static function move(Product $p, string $type, float $qty, array $o = []): StockMovement
    {
        $sign = StockMovement::TYPES[$type]['sign'];
        $change = $sign === 0 ? $qty : $sign * abs($qty);
        $new = round((float) $p->qty + $change, 2);
        $p->forceFill(['qty' => $new])->save();

        return StockMovement::create([
            'product_id' => $p->id, 'product_name' => $p->name, 'type' => $type, 'qty' => $change, 'balance_after' => $new,
            'unit_cost' => $o['unit_cost'] ?? null, 'moved_at' => Carbon::parse($o['moved_at'] ?? today())->toDateString(),
            'sale_id' => $o['sale_id'] ?? null, 'purchase_id' => $o['purchase_id'] ?? null,
            'customer_id' => $o['customer_id'] ?? null, 'supplier_id' => $o['supplier_id'] ?? null, 'reverses_id' => $o['reverses_id'] ?? null, 'note' => $o['note'] ?? null,
        ]);
    }

    // ضبط الكمية على رقم محدد (استيراد، جرد، تعديل يدوي) بتسجيل الفرق كحركة تسوية
    public static function adjustTo(Product $p, float $target, array $o = []): ?StockMovement
    {
        $delta = round($target - (float) $p->qty, 2);
        if (abs($delta) < 0.005) return null;
        $label = (float) $p->qty == 0.0 ? 'رصيد افتتاحي' : 'تسوية جرد';
        $o['note'] = $label.(! empty($o['note']) ? ' — '.$o['note'] : '');
        return self::move($p, 'adjustment', $delta, $o);
    }
}
