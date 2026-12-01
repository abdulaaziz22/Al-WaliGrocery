<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $t) {
                $t->id(); $t->string('name'); $t->string('email')->unique(); $t->timestamp('email_verified_at')->nullable();
                $t->string('password'); $t->rememberToken(); $t->timestamps();
            });
        }
        Schema::table('users', function (Blueprint $t) {
            $t->string('username')->nullable()->unique();
            $t->boolean('is_admin')->default(false);
            $t->boolean('active')->default(true);
            $t->text('permissions')->nullable();                 // قائمة الصلاحيات (JSON)
        });
        // من سجّل المستند ومن عدّله أو ألغاه
        foreach (['sales', 'purchases', 'payments', 'supplier_payments'] as $table)
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('user_id')->nullable();
                $t->unsignedBigInteger('voided_by')->nullable();
                $t->unsignedBigInteger('edited_by')->nullable();
            });
    }
    public function down(): void
    {
        foreach (['sales', 'purchases', 'payments', 'supplier_payments'] as $table)
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['user_id', 'voided_by', 'edited_by']));
        Schema::table('users', function (Blueprint $t) { $t->dropUnique(['username']); $t->dropColumn(['username', 'is_admin', 'active', 'permissions']); });
    }
};
