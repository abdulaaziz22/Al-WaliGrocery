<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CashTransaction extends Model
{
    public const TYPES = [
        'cash_sale'        => ['label' => 'بيع نقدي',            'sign' => 1],
        'customer_payment' => ['label' => 'دفعة من عميل',        'sign' => 1],
        'deposit'          => ['label' => 'إيداع / رصيد افتتاحي', 'sign' => 1],
        'cash_purchase'    => ['label' => 'شراء نقدي',           'sign' => -1],
        'supplier_payment' => ['label' => 'دفعة لمورد',          'sign' => -1],
        'withdrawal'       => ['label' => 'سحب / مصروف',         'sign' => -1],
        'reversal'         => ['label' => 'عكس حركة (إلغاء/تعديل)', 'sign' => 0],
    ];
    protected $fillable = ['type','amount','balance_after','tx_date','sale_id','purchase_id','payment_id','supplier_payment_id','party_name','reverses_id','note'];
    protected $casts = ['tx_date' => 'date', 'voided_at' => 'datetime', 'amount' => 'float', 'balance_after' => 'float'];
}
