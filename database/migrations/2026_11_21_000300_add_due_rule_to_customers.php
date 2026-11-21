<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $t) {
            $t->string('due_rule')->default('month_end');          // month_end | days
            $t->unsignedTinyInteger('cutoff_day')->nullable()->default(25);
        });
    }
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $t) { $t->dropColumn(['due_rule', 'cutoff_day']); });
    }
};
