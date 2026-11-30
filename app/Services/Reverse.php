<?php
namespace App\Services;
use App\Models\{CashTransaction, Product, StockMovement};

// عكس الأثر بقيود مضادة بدل الحذف: يبقى السجل كاملاً ويمكن تتبع ما جرى
class Reverse
{
    // يعكس حركات المخزون الأصلية للمستند ($col = sale_id | purchase_id) التي لم تُعكس بعد
    public static function stock(string $col, int $id, string $note): void
    {
        $rows = StockMovement::where($col, $id)->whereNull('reverses_id')
            ->whereNotIn('id', function ($q) { $q->select('reverses_id')->from('stock_movements')->whereNotNull('reverses_id'); })->get();
        foreach ($rows as $m) {
            $p = $m->product_id ? Product::find($m->product_id) : null;
            if (! $p) continue;                                   // الصنف محذوف: لا يمكن تعديل كميته
            Stock::move($p, 'reversal', -$m->qty, [$col => $id, 'reverses_id' => $m->id, 'unit_cost' => $m->unit_cost, 'note' => $note]);
        }
    }

    // يعكس قيود الصندوق الأصلية للمستند ($col = sale_id | purchase_id | payment_id | supplier_payment_id)
    public static function cash(string $col, int $id, string $note): void
    {
        foreach (CashTransaction::where($col, $id)->whereNull('voided_at')->whereNull('reverses_id')->get() as $t)
            self::cashTx($t, $note);
    }

    public static function cashTx(CashTransaction $t, string $note, ?string $reason = null): void
    {
        Cashbox::record('reversal', -$t->amount, ['sale_id' => $t->sale_id, 'purchase_id' => $t->purchase_id, 'payment_id' => $t->payment_id,
            'supplier_payment_id' => $t->supplier_payment_id, 'party_name' => $t->party_name, 'reverses_id' => $t->id, 'note' => $note]);
        $t->forceFill(['voided_at' => now(), 'void_reason' => $reason])->save();
    }
}
