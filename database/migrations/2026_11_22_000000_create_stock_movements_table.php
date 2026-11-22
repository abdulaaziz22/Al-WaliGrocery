<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('product_name');
            $t->string('type');                                   // purchase, sale, customer_return, supplier_return, damage, adjustment
            $t->decimal('qty', 12, 2);                            // التغيير بالإشارة: + دخول، - خروج
            $t->decimal('balance_after', 12, 2);
            $t->decimal('unit_cost', 12, 2)->nullable();
            $t->date('moved_at');
            $t->unsignedBigInteger('sale_id')->nullable();
            $t->unsignedBigInteger('purchase_id')->nullable();
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->unsignedBigInteger('supplier_id')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['product_id', 'id']);
            $t->index('moved_at');
        });

        // رصيد افتتاحي للأصناف الموجودة قبل تفعيل تتبع الحركة
        foreach (DB::table('products')->where('qty', '!=', 0)->get() as $p) {
            DB::table('stock_movements')->insert([
                'product_id' => $p->id, 'product_name' => $p->name, 'type' => 'adjustment', 'qty' => $p->qty, 'balance_after' => $p->qty,
                'unit_cost' => $p->cost, 'moved_at' => now()->toDateString(), 'note' => 'رصيد افتتاحي (قبل تفعيل تتبع الحركة)',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
    public function down(): void { Schema::dropIfExists('stock_movements'); }
};
