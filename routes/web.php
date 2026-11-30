<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{DashboardController, CustomerController, ProductController, SaleController, PaymentController, SupplierController, PurchaseController, SupplierPaymentController, StockController, CashboxController, InvoiceController, BackupController};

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

// المستندات الملغاة تبقى قابلة للفتح (للسجل) رغم إخفائها من الأرصدة
Route::bind('sale', fn ($v) => \App\Models\Sale::withoutGlobalScopes()->findOrFail($v));
Route::bind('purchase', fn ($v) => \App\Models\Purchase::withoutGlobalScopes()->findOrFail($v));
Route::bind('payment', fn ($v) => \App\Models\Payment::withoutGlobalScopes()->findOrFail($v));
Route::bind('supplierPayment', fn ($v) => \App\Models\SupplierPayment::withoutGlobalScopes()->findOrFail($v));

Route::get('sales/{sale}/edit', [SaleController::class, 'edit'])->name('sales.edit');
Route::put('sales/{sale}', [SaleController::class, 'update'])->name('sales.update');
Route::post('sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');
Route::get('purchases/{purchase}/edit', [PurchaseController::class, 'edit'])->name('purchases.edit');
Route::put('purchases/{purchase}', [PurchaseController::class, 'update'])->name('purchases.update');
Route::post('purchases/{purchase}/void', [PurchaseController::class, 'void'])->name('purchases.void');
Route::get('payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit');
Route::put('payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
Route::post('payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');
Route::get('supplier-payments/{supplierPayment}/edit', [SupplierPaymentController::class, 'edit'])->name('supplier-payments.edit');
Route::put('supplier-payments/{supplierPayment}', [SupplierPaymentController::class, 'update'])->name('supplier-payments.update');
Route::post('supplier-payments/{supplierPayment}/void', [SupplierPaymentController::class, 'void'])->name('supplier-payments.void');
Route::post('cashbox/{cashTransaction}/void', [CashboxController::class, 'void'])->name('cashbox.void');

Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');

Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
Route::post('backups/restore-upload', [BackupController::class, 'restoreUpload'])->name('backups.restoreUpload');
Route::get('backups/{file}/download', [BackupController::class, 'download'])->name('backups.download')->where('file', '[A-Za-z0-9_.\-]+');
Route::post('backups/{file}/restore', [BackupController::class, 'restore'])->name('backups.restore')->where('file', '[A-Za-z0-9_.\-]+');
Route::delete('backups/{file}', [BackupController::class, 'destroy'])->name('backups.destroy')->where('file', '[A-Za-z0-9_.\-]+');
