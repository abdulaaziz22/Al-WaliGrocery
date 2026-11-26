<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // الفاتورة النقدية لا تُنسب لحساب عميل أو مورد: نجعل الربط اختيارياً ونحفظ اسماً حراً بدلاً منه
        Schema::table('sales', function (Blueprint $t) { $t->unsignedBigInteger('customer_id')->nullable()->change(); });
        Schema::table('sales', function (Blueprint $t) { $t->string('customer_name')->nullable(); });
        Schema::table('purchases', function (Blueprint $t) { $t->unsignedBigInteger('supplier_id')->nullable()->change(); });
        Schema::table('purchases', function (Blueprint $t) { $t->string('supplier_name')->nullable(); });

        Schema::create('cash_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('type');                       // cash_sale, cash_purchase, customer_payment, supplier_payment, deposit, withdrawal
            $t->decimal('amount', 12, 2);             // بالإشارة: + داخل للصندوق، - خارج منه
            $t->decimal('balance_after', 12, 2);
            $t->date('tx_date');
            $t->unsignedBigInteger('sale_id')->nullable();
            $t->unsignedBigInteger('purchase_id')->nullable();
            $t->unsignedBigInteger('payment_id')->nullable();
            $t->unsignedBigInteger('supplier_payment_id')->nullable();
            $t->string('party_name')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index('tx_date');
        });

        // نقل الفواتير النقدية السابقة من حسابات العملاء والموردين إلى الصندوق
        $rows = [];
        foreach (DB::table('sales')->where('payment_type', 'cash')->get() as $s) {
            $name = $s->customer_id ? DB::table('customers')->where('id', $s->customer_id)->value('name') : null;
            DB::table('payments')->where('sale_id', $s->id)->delete();
            DB::table('sales')->where('id', $s->id)->update(['customer_id' => null, 'customer_name' => $name]);
            $rows[] = ['date' => $s->invoice_date, 'k' => 0, 'id' => $s->id, 'type' => 'cash_sale', 'amt' => (float) $s->total,
                       'sale_id' => $s->id, 'purchase_id' => null, 'party' => $name, 'note' => 'فاتورة بيع نقدي #'.$s->id];
        }
        foreach (DB::table('purchases')->where('payment_type', 'cash')->get() as $p) {
            $name = $p->supplier_id ? DB::table('suppliers')->where('id', $p->supplier_id)->value('name') : null;
            DB::table('supplier_payments')->where('purchase_id', $p->id)->delete();
            DB::table('purchases')->where('id', $p->id)->update(['supplier_id' => null, 'supplier_name' => $name]);
            $rows[] = ['date' => $p->invoice_date, 'k' => 1, 'id' => $p->id, 'type' => 'cash_purchase', 'amt' => -(float) $p->total,
                       'sale_id' => null, 'purchase_id' => $p->id, 'party' => $name, 'note' => 'فاتورة شراء نقدي #'.$p->id];
        }
        usort($rows, fn ($a, $b) => [$a['date'], $a['k'], $a['id']] <=> [$b['date'], $b['k'], $b['id']]);
        $bal = 0.0;
        foreach ($rows as $r) {
            $bal = round($bal + $r['amt'], 2);
            DB::table('cash_transactions')->insert([
                'type' => $r['type'], 'amount' => $r['amt'], 'balance_after' => $bal, 'tx_date' => $r['date'],
                'sale_id' => $r['sale_id'], 'purchase_id' => $r['purchase_id'], 'party_name' => $r['party'], 'note' => $r['note'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
    public function down(): void { Schema::dropIfExists('cash_transactions'); }
};
