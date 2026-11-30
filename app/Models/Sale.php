<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Sale extends Model
{
    use \App\Models\Concerns\Voidable;
    protected $fillable = ['customer_id','invoice_date','due_date','total','notes','payment_type','customer_name'];
    protected $casts = ['invoice_date' => 'date', 'due_date' => 'date'];
    public function customer() { return $this->belongsTo(Customer::class); }
    public function items() { return $this->hasMany(SaleItem::class); }
}
