<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['sales', 'purchases', 'payments', 'supplier_payments'] as $table)
            Schema::table($table, function (Blueprint $t) {
                $t->timestamp('voided_at')->nullable();        // وقت الإلغاء (المستند الملغى يبقى للسجل ولا يدخل في الأرصدة)
                $t->string('void_reason')->nullable();
                $t->timestamp('edited_at')->nullable();
            });
        Schema::table('cash_transactions', function (Blueprint $t) {
            $t->timestamp('voided_at')->nullable();
            $t->string('void_reason')->nullable();
            $t->unsignedBigInteger('reverses_id')->nullable();   // القيد العكسي يشير إلى القيد الأصلي
        });
        Schema::table('stock_movements', function (Blueprint $t) { $t->unsignedBigInteger('reverses_id')->nullable(); });
    }
    public function down(): void
    {
        foreach (['sales', 'purchases', 'payments', 'supplier_payments'] as $table)
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['voided_at', 'void_reason', 'edited_at']));
        Schema::table('cash_transactions', fn (Blueprint $t) => $t->dropColumn(['voided_at', 'void_reason', 'reverses_id']));
        Schema::table('stock_movements', fn (Blueprint $t) => $t->dropColumn('reverses_id'));
    }
};
