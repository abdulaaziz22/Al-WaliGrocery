<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];
    private static ?array $cache = null;

    // ملاحظة: لا نسمّيها load لأن Eloquent يملك دالة بهذا الاسم
    private static function readAll(): array { return self::$cache ??= self::query()->pluck('value', 'key')->all(); }

    public static function val(string $key, $default = null)
    {
        $v = self::readAll()[$key] ?? null;
        return ($v === null || $v === '') ? $default : $v;
    }

    public static function put(array $pairs): void
    {
        foreach ($pairs as $k => $v) self::updateOrCreate(['key' => $k], ['value' => $v]);
        self::$cache = null;
    }

    public static function currency(): string
    {
        return self::val('currency', 'SAR') === 'YER' ? 'ر.ي' : 'ر.س';
    }

    // بيانات المتجر المطبوعة على الفواتير والسندات
    public static function store(): array
    {
        return [
            'name'     => self::val('store_name', 'دفتر الآجل'),
            'location' => self::val('store_location', ''),
            'phone'    => self::val('store_phone', ''),
            'accounts' => array_values(array_filter(preg_split('/\r\n|\r|\n/', (string) self::val('store_accounts', '')), fn ($l) => trim($l) !== '')),
            'footer'   => self::val('receipt_footer', 'شكراً لتعاملكم معنا'),
        ];
    }
}
