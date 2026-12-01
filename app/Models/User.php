<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    // المدير يملك كل الصلاحيات تلقائياً. أما الموظف فيأخذ فقط ما يُحدَّد له.
    public const PERMS = [
        'sales'           => 'فواتير البيع وسندات القبض من العملاء',
        'purchases'       => 'فواتير الشراء والموردون ودفعاتهم',
        'edit'            => 'تعديل الفواتير والسندات',
        'void'            => 'إلغاء الفواتير والسندات وحركات الصندوق',
        'manage_people'   => 'إضافة وتعديل العملاء والموردين وسقوفهم',
        'manage_products' => 'إضافة وتعديل البضاعة وحركات المخزون اليدوية',
        'view_costs'      => 'رؤية الكلفة والأرباح واستيراد البضاعة بالكلفة',
        'cashbox'         => 'الصندوق (عرض وحركات يدوية)',
        'backups'         => 'النسخ الاحتياطي والاستعادة',
    ];

    protected $fillable = ['name', 'username', 'email', 'password', 'is_admin', 'active', 'permissions'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['password' => 'hashed', 'is_admin' => 'boolean', 'active' => 'boolean', 'permissions' => 'array'];

    // يتحقق أن المستخدم يملك كل الصلاحيات المذكورة. الكلمة admin تعني المدير فقط.
    public function hasPerm(string ...$perms): bool
    {
        if ($this->is_admin) return true;
        $mine = $this->permissions ?? [];
        foreach ($perms as $p) if (! in_array($p, $mine, true)) return false;
        return true;
    }
}
