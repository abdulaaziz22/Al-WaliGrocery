<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = ['name','phone','address','credit_limit','default_days','active','notes'];
    protected $casts = ['active' => 'boolean'];

    public function purchases() { return $this->hasMany(Purchase::class); }
    public function payments() { return $this->hasMany(SupplierPayment::class); }

    // الرصيد المستحق = إجمالي المبيعات - إجمالي الدفعات
    public function getBalanceAttribute()
    {
        return ($this->purchases_sum_total ?? $this->purchases()->sum('total'))
             - ($this->payments_sum_amount ?? $this->payments()->sum('amount'));
    }
    // المتأخر: الفواتير التي حل موعدها بعد خصم الدفعات منها بالترتيب (الأقدم أولاً)
    public function getOverdueAttribute()
    {
        $due = $this->purchases()->where('due_date', '<', today())->sum('total');
        $paid = $this->payments_sum_amount ?? $this->payments()->sum('amount');
        return max(0, $due - $paid);
    }
    public function getUsageAttribute()
    {
        return $this->credit_limit > 0 ? round($this->balance / $this->credit_limit * 100) : 0;
    }
}
