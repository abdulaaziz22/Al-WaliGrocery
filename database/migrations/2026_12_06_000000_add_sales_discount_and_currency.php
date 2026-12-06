<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $t) {
            $t->decimal('discount', 12, 2)->default(0)->after('total');
        });
        DB::table('settings')->updateOrInsert(['key' => 'currency'], [
            'value' => 'SAR', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('sales', fn (Blueprint $t) => $t->dropColumn('discount'));
        DB::table('settings')->where('key', 'currency')->delete();
    }
};
