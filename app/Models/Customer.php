<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['name','phone','address','credit_limit','default_days','active','notes'];
    protected $casts = ['active' => 'boolean'];

    public function sales() { return $this->hasMany(Sale::class); }
    public function payments() { return $this->hasMany(Payment::class); }

    // الرصيد المستحق = إجمالي المبيعات - إجمالي الدفعات
    public function getBalanceAttribute()
    {
        return ($this->sales_sum_total ?? $this->sales()->sum('total'))
             - ($this->payments_sum_amount ?? $this->payments()->sum('amount'));
    }
    // المتأخر: الفواتير التي حل موعدها بعد خصم الدفعات منها بالترتيب (الأقدم أولاً)
    public function getOverdueAttribute()
    {
        $due = $this->sales()->where('due_date', '<', today())->sum('total');
        $paid = $this->payments_sum_amount ?? $this->payments()->sum('amount');
        return max(0, $due - $paid);
    }
    public function getUsageAttribute()
    {
        return $this->credit_limit > 0 ? round($this->balance / $this->credit_limit * 100) : 0;
    }
}
