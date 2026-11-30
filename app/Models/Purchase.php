<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Purchase extends Model
{
    use \App\Models\Concerns\Voidable;
    protected $fillable = ['supplier_id','invoice_date','due_date','ref_no','total','notes','payment_type','supplier_name'];
    protected $casts = ['invoice_date' => 'date', 'due_date' => 'date'];
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function items() { return $this->hasMany(PurchaseItem::class); }
}
