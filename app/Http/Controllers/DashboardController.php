<?php
namespace App\Http\Controllers;
use App\Models\{Customer, Supplier};

class DashboardController extends Controller
{
    public function __invoke()
    {
        $customers = Customer::withSum('sales', 'total')->withSum('payments', 'amount')->get();
        $suppliers = Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')->get();
        return view('dashboard', [
            'totalDebt' => $customers->sum->balance,
            'overdue'   => $customers->filter(fn ($c) => $c->overdue > 0)->sortByDesc('overdue'),
            'nearLimit' => $customers->filter(fn ($c) => $c->credit_limit > 0 && $c->usage >= 80)->sortByDesc('usage'),
            'count'     => $customers->count(),
            'owed'      => $suppliers->sum->balance,
            'cash'      => \App\Services\Cashbox::balance(),
            'supOverdue' => $suppliers->filter(fn ($s) => $s->overdue > 0)->sortByDesc('overdue'),
        ]);
    }
}
