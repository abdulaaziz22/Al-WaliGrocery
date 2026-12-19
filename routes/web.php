<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{AuthController, UserController, DashboardController, CustomerController, ProductController, SaleController, PaymentController,
    SupplierController, PurchaseController, SupplierPaymentController, StockController, CashboxController, InvoiceController, BackupController,
    PrintController, SettingsController, StatementController, BankTransferController};
use App\Http\Middleware\{ActiveUser, Perm};

// ---------- الدخول ----------
Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.attempt');
Route::get('setup', [AuthController::class, 'showSetup'])->name('setup');
Route::post('setup', [AuthController::class, 'setup'])->name('setup.store');

// المستندات الملغاة تبقى قابلة للفتح (للسجل) رغم إخفائها من الأرصدة
Route::bind('sale', fn ($v) => \App\Models\Sale::withoutGlobalScopes()->findOrFail($v));
Route::bind('purchase', fn ($v) => \App\Models\Purchase::withoutGlobalScopes()->findOrFail($v));
Route::bind('payment', fn ($v) => \App\Models\Payment::withoutGlobalScopes()->findOrFail($v));
Route::bind('supplierPayment', fn ($v) => \App\Models\SupplierPayment::withoutGlobalScopes()->findOrFail($v));

// يستقبل بيانات SMS من هاتف أندرويد مخصص، محمياً برمز في BANK_SMS_INGEST_TOKEN.
Route::post('api/bank-sms', [BankTransferController::class, 'ingest'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->name('api.bank-sms');

// ---------- كل ما يلي يتطلب تسجيل الدخول ----------
Route::middleware(['auth', ActiveUser::class])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    // المستخدمون وبيانات المتجر (للمدير فقط)
    Route::middleware(Perm::with('admin'))->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    });

    // العملاء: القراءة للجميع، والإضافة والتعديل بصلاحية manage_people
    Route::middleware(Perm::with('manage_people'))->group(function () {
        Route::resource('customers', CustomerController::class)->only(['create', 'store', 'edit', 'update']);
    });
    Route::resource('customers', CustomerController::class)->only(['index', 'show']);

    // المبيعات والدفعات من العملاء
    Route::middleware(Perm::with('sales'))->group(function () {
        Route::get('sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::post('sales', [SaleController::class, 'store'])->name('sales.store');
        Route::get('quotes/create', [SaleController::class, 'create'])->name('quotes.create');
        Route::post('quotes', [SaleController::class, 'store'])->name('quotes.store');
        Route::post('quotes/{sale}/convert', [SaleController::class, 'convert'])->name('quotes.convert');
        Route::get('payments/create', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::middleware(Perm::with('edit'))->group(function () {
            Route::get('sales/{sale}/edit', [SaleController::class, 'edit'])->name('sales.edit');
            Route::put('sales/{sale}', [SaleController::class, 'update'])->name('sales.update');
            Route::get('quotes/{sale}/edit', [SaleController::class, 'edit'])->name('quotes.edit');
            Route::put('quotes/{sale}', [SaleController::class, 'update'])->name('quotes.update');
            Route::get('payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit');
            Route::put('payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
        });
        Route::middleware(Perm::with('void'))->group(function () {
        Route::post('sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');
            Route::post('quotes/{sale}/void', [SaleController::class, 'void'])->name('quotes.void');
            Route::post('payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');
        });
    });
    Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::get('sales/{sale}/pdf', [SaleController::class, 'pdf'])->name('sales.pdf');
    Route::get('quotes/{sale}', [SaleController::class, 'show'])->name('quotes.show');
    Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::get('payments/{payment}/pdf', [PaymentController::class, 'pdf'])->name('payments.pdf');

    // الحوالات البنكية الواردة من SMS، والمراجعة اليدوية قبل إنشاء دفعة.
    Route::middleware(Perm::with('sales'))->group(function () {
        Route::get('bank-transfers', [BankTransferController::class, 'index'])->name('bank-transfers.index');
        Route::post('bank-transfers/{bankTransfer}/approve', [BankTransferController::class, 'approve'])->name('bank-transfers.approve');
        Route::post('bank-transfers/{bankTransfer}/reject', [BankTransferController::class, 'reject'])->name('bank-transfers.reject');
    });

    // المشتريات والموردون (تكشف أسعار الشراء، فتتطلب صلاحية purchases)
    Route::middleware(Perm::with('purchases'))->group(function () {
        Route::middleware(Perm::with('manage_people'))->group(function () {
            Route::resource('suppliers', SupplierController::class)->only(['create', 'store', 'edit', 'update']);
        });
        Route::resource('suppliers', SupplierController::class)->only(['index', 'show']);
        Route::get('purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('supplier-payments/create', [SupplierPaymentController::class, 'create'])->name('supplier-payments.create');
        Route::post('supplier-payments', [SupplierPaymentController::class, 'store'])->name('supplier-payments.store');
        Route::middleware(Perm::with('edit'))->group(function () {
            Route::get('purchases/{purchase}/edit', [PurchaseController::class, 'edit'])->name('purchases.edit');
            Route::put('purchases/{purchase}', [PurchaseController::class, 'update'])->name('purchases.update');
            Route::get('supplier-payments/{supplierPayment}/edit', [SupplierPaymentController::class, 'edit'])->name('supplier-payments.edit');
            Route::put('supplier-payments/{supplierPayment}', [SupplierPaymentController::class, 'update'])->name('supplier-payments.update');
        });
        Route::middleware(Perm::with('void'))->group(function () {
            Route::post('purchases/{purchase}/void', [PurchaseController::class, 'void'])->name('purchases.void');
            Route::post('supplier-payments/{supplierPayment}/void', [SupplierPaymentController::class, 'void'])->name('supplier-payments.void');
        });
        Route::get('purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
        Route::get('purchases/{purchase}/pdf', [PurchaseController::class, 'pdf'])->name('purchases.pdf');
        Route::get('supplier-payments/{supplierPayment}', [SupplierPaymentController::class, 'show'])->name('supplier-payments.show');
        Route::get('supplier-payments/{supplierPayment}/pdf', [SupplierPaymentController::class, 'pdf'])->name('supplier-payments.pdf');
    });

    // البضاعة والمخزون
    Route::middleware(Perm::with('manage_products', 'view_costs'))->group(function () {       // تحتوي الكلفة
        Route::get('products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');
        Route::post('products/bulk', [ProductController::class, 'bulkStore'])->name('products.bulk.store');
        Route::post('products/import', [ProductController::class, 'import'])->name('products.import');
    });
    Route::middleware(Perm::with('manage_products'))->group(function () {
        Route::resource('products', ProductController::class)->only(['store', 'edit', 'update', 'destroy']);
        Route::get('stock/create', [StockController::class, 'create'])->name('stock.create');
        Route::post('stock', [StockController::class, 'store'])->name('stock.store');
    });
    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('products/{product}/movements', [StockController::class, 'product'])->name('stock.product');

    // الصندوق
    Route::middleware(Perm::with('cashbox'))->group(function () {
        Route::get('cashbox', [CashboxController::class, 'index'])->name('cashbox.index');
        Route::post('cashbox', [CashboxController::class, 'store'])->name('cashbox.store');
        Route::post('cashbox/{cashTransaction}/void', [CashboxController::class, 'void'])->middleware(Perm::with('void'))->name('cashbox.void');
    });

    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('print/{type}/{id}', [PrintController::class, 'show'])->name('print.show')->where('id', '[0-9]+');

    // كشف حساب عميل أو مورد لمدة محددة (عرض وطباعة و PDF)
    Route::get('statements/{type}/{id}', [StatementController::class, 'show'])
        ->name('statements.show')->where(['type' => 'customers|suppliers', 'id' => '[0-9]+']);

    // النسخ الاحتياطي
    Route::middleware(Perm::with('backups'))->group(function () {
        Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
        Route::post('backups/restore-upload', [BackupController::class, 'restoreUpload'])->name('backups.restoreUpload');
        Route::get('backups/{file}/download', [BackupController::class, 'download'])->name('backups.download')->where('file', '[A-Za-z0-9_.\-]+');
        Route::post('backups/{file}/restore', [BackupController::class, 'restore'])->name('backups.restore')->where('file', '[A-Za-z0-9_.\-]+');
        Route::delete('backups/{file}', [BackupController::class, 'destroy'])->name('backups.destroy')->where('file', '[A-Za-z0-9_.\-]+');
    });
});
