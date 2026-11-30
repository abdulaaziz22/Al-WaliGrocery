<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PurchaseItem extends Model { protected $fillable = ['purchase_id','product_id','name','barcode','qty','amount','cost'];
    public function product() { return $this->belongsTo(Product::class); }
    // مبلغ السطر كما أُدخل (قد يُدخل المبلغ مباشرة ثم تُحسب الكمية)
    public function getLineTotalAttribute() { return $this->amount ?? $this->qty * $this->cost; }
}
