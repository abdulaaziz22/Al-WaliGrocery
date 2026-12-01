<?php
namespace App\Models\Concerns;
use Illuminate\Database\Eloquent\Builder;

// المستند الملغى لا يظهر في الاستعلامات والأرصدة (يُجلب صراحةً عند فتح صفحته)
trait Voidable
{
    public static function bootVoidable(): void
    {
        static::addGlobalScope('active', fn (Builder $q) => $q->whereNull($q->getModel()->getTable().'.voided_at'));
        static::creating(function ($m) { if (empty($m->user_id) && auth()->check()) $m->user_id = auth()->id(); });   // من سجّل المستند
    }
    public function initializeVoidable(): void
    {
        $this->mergeCasts(['voided_at' => 'datetime', 'edited_at' => 'datetime']);
    }
    public function isVoided(): bool { return $this->voided_at !== null; }
    public function user() { return $this->belongsTo(\App\Models\User::class, 'user_id'); }
    public function voider() { return $this->belongsTo(\App\Models\User::class, 'voided_by'); }
    public function editor() { return $this->belongsTo(\App\Models\User::class, 'edited_by'); }
}
