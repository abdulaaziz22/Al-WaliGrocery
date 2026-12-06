<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('products', function (Blueprint $t) { $t->string('category')->nullable()->after('name'); $t->decimal('carton_qty', 12, 2)->nullable()->after('unit'); $t->decimal('carton_price', 12, 2)->nullable()->after('price'); });
        foreach (['sale_items', 'purchase_items'] as $table) Schema::table($table, function (Blueprint $t) { $t->string('unit')->default('حبة')->after('name'); $t->decimal('unit_factor', 12, 2)->default(1)->after('unit'); });
    }
    public function down(): void {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['category', 'carton_qty', 'carton_price']));
        foreach (['sale_items', 'purchase_items'] as $table) Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['unit', 'unit_factor']));
    }
};
