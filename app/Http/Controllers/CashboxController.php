<?php
namespace App\Http\Controllers;
use App\Models\CashTransaction;
use App\Services\{Cashbox, Reverse};
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class CashboxController extends Controller
{
    public function index(Request $r)
    {
        $q = CashTransaction::query()
            ->when($r->type, fn ($x) => $x->where('type', $r->type))
            ->when($r->from, fn ($x) => $x->whereDate('tx_date', '>=', $r->from))
            ->when($r->to, fn ($x) => $x->whereDate('tx_date', '<=', $r->to));
        $real = fn ($x) => $x->whereNull('voided_at')->where('type', '!=', 'reversal');      // الإجماليات بدون الملغى وقيوده العكسية
        $in = $real(clone $q)->where('amount', '>', 0)->sum('amount');
        $out = abs($real(clone $q)->where('amount', '<', 0)->sum('amount'));
        $rows = $q->orderByDesc('id')->paginate(50)->withQueryString();
        $balance = Cashbox::balance();
        $todayIn = $real(CashTransaction::whereDate('tx_date', today()))->where('amount', '>', 0)->sum('amount');
        $todayOut = abs($real(CashTransaction::whereDate('tx_date', today()))->where('amount', '<', 0)->sum('amount'));
        return view('cashbox.index', compact('rows', 'in', 'out', 'balance', 'todayIn', 'todayOut'));
    }

    // حركة يدوية: إيداع / رصيد افتتاحي، أو سحب / مصروف
    public function store(Request $r)
    {
        $d = $r->validate(['type' => 'required|in:deposit,withdrawal', 'amount' => 'required|numeric|min:0.01',
                           'tx_date' => 'required|date', 'note' => 'nullable|string|max:255']);
        Cashbox::record($d['type'], $d['amount'], ['date' => $d['tx_date'], 'note' => $d['note'] ?? null]);
        return back()->with('ok', 'تم تسجيل الحركة في الصندوق');
    }

    // إلغاء حركة يدوية (إيداع/سحب) بقيد عكسي. حركات الفواتير والسندات تُلغى من مستنداتها
    public function void(Request $r, CashTransaction $cashTransaction)
    {
        abort_unless(in_array($cashTransaction->type, ['deposit', 'withdrawal']) && ! $cashTransaction->voided_at, 403, 'لا يمكن إلغاء هذه الحركة من هنا.');
        $reason = $r->validate(['reason' => 'nullable|string|max:255'])['reason'] ?? null;
        DB::transaction(fn () => Reverse::cashTx($cashTransaction, 'إلغاء حركة يدوية #'.$cashTransaction->id, $reason));
        return back()->with('ok', 'تم إلغاء الحركة بقيد عكسي');
    }
}
