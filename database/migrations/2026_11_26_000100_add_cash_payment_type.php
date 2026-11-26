<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $t) { $t->string('payment_type')->default('credit'); });          // credit | cash
        Schema::table('purchases', function (Blueprint $t) { $t->string('payment_type')->default('credit'); });
        Schema::table('payments', function (Blueprint $t) { $t->unsignedBigInteger('sale_id')->nullable(); });           // دفعة نقدية مرتبطة بفاتورة
        Schema::table('supplier_payments', function (Blueprint $t) { $t->unsignedBigInteger('purchase_id')->nullable(); });
    }
    public function down(): void
    {
        Schema::table('sales', fn (Blueprint $t) => $t->dropColumn('payment_type'));
        Schema::table('purchases', fn (Blueprint $t) => $t->dropColumn('payment_type'));
        Schema::table('payments', fn (Blueprint $t) => $t->dropColumn('sale_id'));
        Schema::table('supplier_payments', fn (Blueprint $t) => $t->dropColumn('purchase_id'));
    }
};
