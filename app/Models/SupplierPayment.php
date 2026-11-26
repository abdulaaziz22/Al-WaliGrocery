<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SupplierPayment extends Model
{
    protected $fillable = ['supplier_id','purchase_id','paid_at','amount','method','note'];
    protected $casts = ['paid_at' => 'date'];
    public function supplier() { return $this->belongsTo(Supplier::class); }
}
