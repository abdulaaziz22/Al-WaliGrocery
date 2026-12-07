<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['name','phone','address','credit_limit','default_days','due_rule','cutoff_day','active','notes'];
    protected $casts = ['active' => 'boolean'];

    // تاريخ الاستحقاق: نهاية الشهر، وإذا كانت الفاتورة بعد يوم القطع (25) فنهاية الشهر التالي
    public function dueDateFor($date)
    {
        $d = \Illuminate\Support\Carbon::parse($date)->startOfDay();
        if (($this->due_rule ?? 'month_end') === 'days') return $d->addDays((int) $this->default_days);
        $cut = $this->cutoff_day ?: 25;
        return ($d->day > $cut ? $d->copy()->startOfMonth()->addMonth() : $d->copy()->startOfMonth())->endOfMonth()->startOfDay();
    }

    // عروض الأسعار لا تدخل في رصيد العميل أو كشوف الحساب.
    public function sales() { return $this->hasMany(Sale::class)->where('document_type', 'sale'); }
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
    public function getWhatsappUrlAttribute(): ?string
    {
        $phone = preg_replace('/\D+/', '', (string) $this->phone);
        if ($phone === '') return null;
        $text = 'السلام عليكم '.$this->name.'، نذكّركم بوجود مبلغ متأخر قدره '.number_format((float) $this->overdue, 2).' '.\App\Models\Setting::currency().'. نرجو التكرم بالسداد. شكراً لتعاملكم معنا.';
        return 'https://wa.me/'.$phone.'?text='.rawurlencode($text);
    }
}
