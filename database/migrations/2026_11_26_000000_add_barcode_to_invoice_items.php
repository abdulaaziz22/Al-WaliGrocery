<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['sale_items', 'purchase_items'] as $table) {
            Schema::table($table, function (Blueprint $t) { $t->string('barcode', 64)->nullable()->after('name'); });
            // الفواتير السابقة: نأخذ الباركود الحالي للصنف المرتبط
            DB::statement("UPDATE $table SET barcode = (SELECT barcode FROM products WHERE products.id = $table.product_id) WHERE product_id IS NOT NULL");
        }
    }
    public function down(): void
    {
        foreach (['sale_items', 'purchase_items'] as $table) Schema::table($table, function (Blueprint $t) { $t->dropColumn('barcode'); });
    }
};
