<?php
namespace App\Http\Controllers;
use App\Models\{Purchase, Sale};
use Illuminate\Http\Request;

// قائمة الفواتير: مبيعات أو مشتريات، مع البحث والتصفية (تشمل النقدية بدون عميل والملغاة)
class InvoiceController extends Controller
{
    public function index(Request $r)
    {
        $kind = in_array($r->kind, ['purchases', 'quotes']) ? $r->kind : 'sales';
        abort_if($kind === 'purchases' && ! $r->user()->hasPerm('purchases'), 403, 'ليست لديك صلاحية لفواتير الشراء.');
        $sales = in_array($kind, ['sales', 'quotes']);
        $party = $sales ? 'customer' : 'supplier';

        [$from, $to] = match ($r->period) {
            'today'      => [today()->toDateString(), today()->toDateString()],
            'month'      => [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            default      => [$r->from, $r->to],
        };

        // الفواتير الملغاة مخفية من الاستعلامات العادية، فنلغي الفلتر ونطبّق حالة الإلغاء بأنفسنا
        $q = ($sales ? Sale::withoutGlobalScopes()->where('document_type', $kind === 'quotes' ? 'quote' : 'sale') : Purchase::withoutGlobalScopes())
            ->with([$party, 'user'])
            ->when($r->q, function ($x) use ($r, $party, $sales) {
                $term = trim($r->q);
                $x->where(function ($w) use ($term, $party, $sales) {
                    $num = ltrim($term, '# ');
                    if ($num !== '' && ctype_digit($num)) $w->orWhere('id', (int) $num);
                    $w->orWhere($party.'_name', 'like', "%{$term}%")
                      ->orWhereHas($party, fn ($c) => $c->where('name', 'like', "%{$term}%"));
                    if (! $sales) $w->orWhere('ref_no', 'like', "%{$term}%");
                });
            })
            ->when($from, fn ($x) => $x->whereDate('invoice_date', '>=', $from))
            ->when($to, fn ($x) => $x->whereDate('invoice_date', '<=', $to))
            ->when(in_array($r->type, ['cash', 'credit']), fn ($x) => $x->where('payment_type', $r->type));

        $status = in_array($r->status, ['voided', 'all']) ? $r->status : 'active';
        if ($status === 'active') $q->whereNull('voided_at');
        elseif ($status === 'voided') $q->whereNotNull('voided_at');

        // الإجماليات للفواتير السارية فقط ضمن نفس التصفية
        $live = (clone $q)->whereNull('voided_at');
        $count = (clone $live)->count();
        $total = (float) (clone $live)->sum('total');
        $cash = (float) (clone $live)->where('payment_type', 'cash')->sum('total');
        $credit = $total - $cash;

        $invoices = $q->orderByDesc('invoice_date')->orderByDesc('id')->paginate(50)->withQueryString();
        return view('invoices.index', compact('invoices', 'kind', 'count', 'total', 'cash', 'credit', 'status', 'from', 'to'));
    }
}
