<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $t) { $t->decimal('amount', 12, 2)->nullable(); });
        Schema::table('purchase_items', function (Blueprint $t) { $t->decimal('amount', 12, 2)->nullable(); });
        DB::statement('UPDATE sale_items SET amount = ROUND(qty * price, 2)');
        DB::statement('UPDATE purchase_items SET amount = ROUND(qty * cost, 2)');
    }
    public function down(): void
    {
        Schema::table('sale_items', fn (Blueprint $t) => $t->dropColumn('amount'));
        Schema::table('purchase_items', fn (Blueprint $t) => $t->dropColumn('amount'));
    }
};
