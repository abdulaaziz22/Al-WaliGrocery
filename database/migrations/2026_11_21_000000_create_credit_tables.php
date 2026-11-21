<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone')->nullable();
            $t->string('address')->nullable();
            $t->decimal('credit_limit', 12, 2)->default(0);
            $t->unsignedSmallInteger('default_days')->default(30);
            $t->boolean('active')->default(true);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('unit')->default('قطعة');
            $t->decimal('price', 12, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('sales', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->date('invoice_date');
            $t->date('due_date');
            $t->decimal('total', 12, 2);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('sale_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->decimal('qty', 12, 2);
            $t->decimal('price', 12, 2);
            $t->timestamps();
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->date('paid_at');
            $t->decimal('amount', 12, 2);
            $t->string('method')->default('نقداً');
            $t->string('note')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['payments', 'sale_items', 'sales', 'products', 'customers'] as $t) Schema::dropIfExists($t);
    }
};
