<?php
namespace App\Services;
use App\Models\CashTransaction;
use Illuminate\Support\Carbon;

// الصندوق: دفتر مستقل عن حسابات العملاء والموردين
class Cashbox
{
    public static function balance(): float
    {
        return (float) CashTransaction::orderByDesc('id')->value('balance_after');
    }

    public static function record(string $type, float $amount, array $o = []): CashTransaction
    {
        $sign = CashTransaction::TYPES[$type]['sign'];
        $signed = $sign === 0 ? $amount : $sign * abs($amount);          // العكسي يأتي بإشارته
        return CashTransaction::create([
            'type' => $type, 'amount' => $signed, 'balance_after' => round(self::balance() + $signed, 2),
            'tx_date' => Carbon::parse($o['date'] ?? today())->toDateString(),
            'sale_id' => $o['sale_id'] ?? null, 'purchase_id' => $o['purchase_id'] ?? null,
            'payment_id' => $o['payment_id'] ?? null, 'supplier_payment_id' => $o['supplier_payment_id'] ?? null,
            'party_name' => $o['party_name'] ?? null, 'reverses_id' => $o['reverses_id'] ?? null, 'note' => $o['note'] ?? null,
        ]);
    }
}
