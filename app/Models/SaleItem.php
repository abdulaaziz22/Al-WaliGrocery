<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SaleItem extends Model { protected $fillable = ['sale_id','product_id','name','barcode','unit','unit_factor','qty','amount','price']; protected $casts = ['unit_factor'=>'float','qty'=>'float','amount'=>'float','price'=>'float'];
    public function product() { return $this->belongsTo(Product::class); }
    // مبلغ السطر كما أُدخل (قد يُدخل المبلغ مباشرة ثم تُحسب الكمية)
    public function getLineTotalAttribute() { return $this->amount ?? $this->qty * $this->price; }
}
