<?php
namespace App\Models\Concerns;
use Illuminate\Database\Eloquent\Builder;

// المستند الملغى لا يظهر في الاستعلامات والأرصدة (يُجلب صراحةً عند فتح صفحته)
trait Voidable
{
    public static function bootVoidable(): void
    {
        static::addGlobalScope('active', fn (Builder $q) => $q->whereNull($q->getModel()->getTable().'.voided_at'));
    }
    public function initializeVoidable(): void
    {
        $this->mergeCasts(['voided_at' => 'datetime', 'edited_at' => 'datetime']);
    }
    public function isVoided(): bool { return $this->voided_at !== null; }
}
