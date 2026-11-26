<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->string('barcode', 64)->nullable()->unique()->after('name');
        });
    }
    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) { $t->dropUnique(['barcode']); $t->dropColumn('barcode'); });
    }
};
