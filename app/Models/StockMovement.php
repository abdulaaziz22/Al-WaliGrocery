<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    // sign: +1 دخول، -1 خروج، 0 = حسب إشارة الكمية (تسوية/جرد)
    public const TYPES = [
        'purchase'        => ['label' => 'شراء بضاعة',           'sign' => 1],
        'sale'            => ['label' => 'بيع بضاعة',            'sign' => -1],
        'customer_return' => ['label' => 'إرجاع من العميل',      'sign' => 1],
        'supplier_return' => ['label' => 'إرجاع للمورد',         'sign' => -1],
        'damage'          => ['label' => 'تلف أو فقدان',         'sign' => -1],
        'adjustment'      => ['label' => 'رصيد افتتاحي / تسوية', 'sign' => 0],
        'reversal'        => ['label' => 'عكس حركة (إلغاء/تعديل)', 'sign' => 0],
    ];
    protected $fillable = ['product_id','product_name','type','qty','balance_after','unit_cost','moved_at','sale_id','purchase_id','customer_id','supplier_id','reverses_id','note'];
    protected $casts = ['moved_at' => 'date', 'qty' => 'float', 'balance_after' => 'float'];

    public function product() { return $this->belongsTo(Product::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
}
