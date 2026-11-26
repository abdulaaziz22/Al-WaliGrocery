<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PurchaseItem extends Model { protected $fillable = ['purchase_id','product_id','name','barcode','qty','cost'];
    public function product() { return $this->belongsTo(Product::class); }
}
