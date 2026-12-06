<?php
namespace App\Http\Controllers;
use App\Models\{Customer, Setting, Supplier};
use App\Services\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// كشف حساب عميل أو مورد لمدة محددة (شهر أو من تاريخ إلى تاريخ أو كل الفترة): عرض وطباعة و PDF
class StatementController extends Controller
{
    private const MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    public function show(Request $r, string $type, int $id)
    {
        $isCustomer = $type === 'customers';
        if (! $isCustomer) abort_unless($r->user()->hasPerm('purchases'), 403, 'ليست لديك صلاحية لكشوف الموردين.');
        $party = $isCustomer ? Customer::findOrFail($id) : Supplier::findOrFail($id);

        [$from, $to, $month, $all] = $this->period($r);
        $data = $this->build($party, $isCustomer, $from, $to) + [
            'type' => $type, 'party' => $party, 'isCustomer' => $isCustomer, 'from' => $from, 'to' => $to, 'month' => $month, 'all' => $all,
            'label' => $this->label($from, $to, $month, $all), 'store' => Setting::store(),
        ];

        if ($r->mode === 'print') return view('statements.print', $data + ['web' => true]);
        if ($r->mode === 'pdf') {
            $name = 'statement-'.$type.'-'.$id.'-'.$from->format('Ymd').'-'.$to->format('Ymd');
            return Pdf::response(view('statements.print', $data + ['web' => false])->render(), $name, $r->boolean('dl'));
        }
        return view('statements.show', $data);
    }

    // المدة: شهر (month=2026-11) أو من/إلى أو كل الفترة (all=1). الافتراضي الشهر الحالي.
    private function period(Request $r): array
    {
        $start = Carbon::create(2000, 1, 1)->startOfDay();
        try {
            if ($r->boolean('all')) return [$start, now()->endOfDay(), null, true];
            if ($r->month && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $r->month)) {
                $d = Carbon::createFromFormat('!Y-m', $r->month);
                return [$d->copy()->startOfMonth(), $d->copy()->endOfMonth(), $r->month, false];
            }
            if ($r->from || $r->to) {
                $from = $r->from ? Carbon::parse($r->from)->startOfDay() : $start;
                $to = $r->to ? Carbon::parse($r->to)->endOfDay() : now()->endOfDay();
                if ($from->gt($to)) [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                return [$from, $to, null, false];
            }
        } catch (\Throwable $e) {}
        $d = now();
        return [$d->copy()->startOfMonth(), $d->copy()->endOfMonth(), $d->format('Y-m'), false];
    }

    private function label(Carbon $from, Carbon $to, ?string $month, bool $all): string
    {
        if ($month) return 'شهر '.self::MONTHS[(int) $from->format('n') - 1].' '.$from->format('Y');
        if ($all) return 'كل الفترة حتى '.$to->format('Y-m-d');
        return 'من '.$from->format('Y-m-d').' إلى '.$to->format('Y-m-d');
    }

    // الرصيد السابق + حركات المدة مرتبة بالتاريخ مع رصيد متراكم (المستندات الملغاة مستبعدة تلقائياً)
    private function build($party, bool $isCustomer, Carbon $from, Carbon $to): array
    {
        $docs = $isCustomer ? $party->sales() : $party->purchases();
        $f = $from->toDateString(); $t = $to->toDateString();

        $opening = (float) ((clone $docs)->whereDate('invoice_date', '<', $f)->sum('total') - $party->payments()->whereDate('paid_at', '<', $f)->sum('amount'));

        $rows = collect();
        foreach ((clone $docs)->with('items')->whereDate('invoice_date', '>=', $f)->whereDate('invoice_date', '<=', $t)->get() as $doc) {
            $names = $doc->items->pluck('name')->take(4)->join('، ').($doc->items->count() > 4 ? '…' : '');
            $rows->push(['date' => $doc->invoice_date, 'k' => 0, 'id' => $doc->id, 'kind' => $isCustomer ? 'sale' : 'purchase',
                'text' => ($isCustomer ? 'فاتورة بيع #' : 'فاتورة شراء #').$doc->id.($doc->payment_type === 'cash' ? ' (نقدي)' : ''), 'sub' => $names,
                'due' => $doc->due_date, 'debit' => (float) $doc->total, 'credit' => 0.0]);
        }
        foreach ($party->payments()->whereDate('paid_at', '>=', $f)->whereDate('paid_at', '<=', $t)->get() as $p) {
            $rows->push(['date' => $p->paid_at, 'k' => 1, 'id' => $p->id, 'kind' => 'payment',
                'text' => ($isCustomer ? 'سند قبض #' : 'سند صرف #').$p->id.' ('.$p->method.')', 'sub' => $p->note,
                'due' => null, 'debit' => 0.0, 'credit' => (float) $p->amount]);
        }

        $run = $opening;
        $rows = $rows->sortBy(fn ($r) => sprintf('%s-%d-%010d', $r['date']->format('Y-m-d'), $r['k'], $r['id']))->values()
            ->map(function ($r) use (&$run) { $run = round($run + $r['debit'] - $r['credit'], 2); $r['balance'] = $run; return $r; });

        return ['opening' => $opening, 'rows' => $rows, 'totalDebit' => (float) $rows->sum('debit'), 'totalCredit' => (float) $rows->sum('credit'), 'closing' => (float) $run];
    }
}
