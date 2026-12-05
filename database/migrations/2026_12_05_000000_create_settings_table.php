<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });
        $defaults = [
            'store_name'     => 'بقالة الولي',
            'store_location' => 'خلف سوق ناصر',
            'store_phone'    => '774866942',
            'store_accounts' => 'حسابات عمقي: 254223990',
            'receipt_footer' => 'شكراً لتعاملكم معنا',
        ];
        foreach ($defaults as $k => $v)
            DB::table('settings')->insert(['key' => $k, 'value' => $v, 'created_at' => now(), 'updated_at' => now()]);
    }
    public function down(): void { Schema::dropIfExists('settings'); }
};
