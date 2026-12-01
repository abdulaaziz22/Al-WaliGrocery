<?php
namespace App\Http\Controllers;
use App\Models\{Customer, Supplier};
use App\Services\{Backup, Cashbox};

class DashboardController extends Controller
{
    public function __invoke()
    {
        try { Backup::autoIfDue(); } catch (\Throwable $e) { report($e); }      // نسخة تلقائية يومية
        $u = auth()->user();
        $canPur = $u->hasPerm('purchases'); $canCash = $u->hasPerm('cashbox'); $canBackup = $u->hasPerm('backups');

        $customers = Customer::withSum('sales', 'total')->withSum('payments', 'amount')->get();
        $suppliers = $canPur ? Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')->get() : collect();
        return view('dashboard', [
            'totalDebt' => $customers->sum->balance,
            'overdue'   => $customers->filter(fn ($c) => $c->overdue > 0)->sortByDesc('overdue'),
            'nearLimit' => $customers->filter(fn ($c) => $c->credit_limit > 0 && $c->usage >= 80)->sortByDesc('usage'),
            'count'     => $customers->count(),
            'owed'      => $suppliers->sum->balance,
            'supOverdue' => $suppliers->filter(fn ($s) => $s->overdue > 0)->sortByDesc('overdue'),
            'cash'      => $canCash ? Cashbox::balance() : 0,
            'lastBackup' => $canBackup ? Backup::lastTime() : null,
            'canPur' => $canPur, 'canCash' => $canCash, 'canBackup' => $canBackup,
        ]);
    }
}
