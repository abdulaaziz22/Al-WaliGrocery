<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model
{
    use \App\Models\Concerns\Voidable;
    protected $fillable = ['customer_id','sale_id','paid_at','amount','method','note'];
    protected $casts = ['paid_at' => 'date'];
    public function customer() { return $this->belongsTo(Customer::class); }
}
