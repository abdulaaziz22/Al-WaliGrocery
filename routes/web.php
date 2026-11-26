<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{DashboardController, CustomerController, ProductController, SaleController, PaymentController, SupplierController, PurchaseController, SupplierPaymentController, StockController, CashboxController};

Route::get('/', DashboardController::class)->name('dashboard');
Route::resource('customers', CustomerController::class)->except(['destroy']);
Route::get('products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');
Route::post('products/bulk', [ProductController::class, 'bulkStore'])->name('products.bulk.store');
Route::post('products/import', [ProductController::class, 'import'])->name('products.import');
Route::resource('products', ProductController::class)->only(['index', 'store', 'destroy', 'edit', 'update']);
Route::get('sales/create', [SaleController::class, 'create'])->name('sales.create');
Route::post('sales', [SaleController::class, 'store'])->name('sales.store');
Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
Route::get('sales/{sale}/pdf', [SaleController::class, 'pdf'])->name('sales.pdf');
Route::get('payments/create', [PaymentController::class, 'create'])->name('payments.create');
Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');

Route::resource('suppliers', SupplierController::class)->except(['destroy']);
Route::get('purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
Route::post('purchases', [PurchaseController::class, 'store'])->name('purchases.store');
Route::get('purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
Route::get('purchases/{purchase}/pdf', [PurchaseController::class, 'pdf'])->name('purchases.pdf');
Route::get('supplier-payments/create', [SupplierPaymentController::class, 'create'])->name('supplier-payments.create');
Route::post('supplier-payments', [SupplierPaymentController::class, 'store'])->name('supplier-payments.store');

Route::get('stock', [StockController::class, 'index'])->name('stock.index');
Route::get('stock/create', [StockController::class, 'create'])->name('stock.create');
Route::post('stock', [StockController::class, 'store'])->name('stock.store');
Route::get('products/{product}/movements', [StockController::class, 'product'])->name('stock.product');

Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
Route::get('payments/{payment}/pdf', [PaymentController::class, 'pdf'])->name('payments.pdf');
Route::get('supplier-payments/{supplierPayment}', [SupplierPaymentController::class, 'show'])->name('supplier-payments.show');
Route::get('supplier-payments/{supplierPayment}/pdf', [SupplierPaymentController::class, 'pdf'])->name('supplier-payments.pdf');

Route::get('cashbox', [CashboxController::class, 'index'])->name('cashbox.index');
Route::post('cashbox', [CashboxController::class, 'store'])->name('cashbox.store');
