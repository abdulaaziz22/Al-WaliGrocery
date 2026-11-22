[1mdiff --git a/app/Http/Controllers/PurchaseController.php b/app/Http/Controllers/PurchaseController.php[m
[1mindex 15a939f..42d64ac 100644[m
[1m--- a/app/Http/Controllers/PurchaseController.php[m
[1m+++ b/app/Http/Controllers/PurchaseController.php[m
[36m@@ -52,4 +52,26 @@[m [mpublic function show(Purchase $purchase)[m
         $supplier = Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')->findOrFail($purchase->supplier_id);[m
         return view('purchases.show', compact('purchase', 'supplier'));[m
     }[m
[32m+[m
[32m+[m[32m    public function pdf(Purchase $purchase)[m
[32m+[m[32m    {[m
[32m+[m[32m        $purchase->load('items');[m
[32m+[m[32m        $supplier = Supplier::withSum('purchases', 'total')->withSum('payments', 'amount')->findOrFail($purchase->supplier_id);[m
[32m+[m[32m        $html = view('purchases.pdf', ['purchase' => $purchase, 'supplier' => $supplier])->render();[m
[32m+[m
[32m+[m[32m        \Illuminate\Support\Facades\File::ensureDirectoryExists(storage_path('app/mpdf'));[m
[32m+[m[32m        $mpdf = new \Mpdf\Mpdf([[m
[32m+[m[32m            'mode' => 'utf-8', 'format' => 'A4', 'default_font' => 'dejavusans',[m
[32m+[m[32m            'margin_top' => 14, 'margin_bottom' => 14, 'margin_left' => 14, 'margin_right' => 14,[m
[32m+[m[32m            'tempDir' => storage_path('app/mpdf'),[m
[32m+[m[32m        ]);[m
[32m+[m[32m        $mpdf->SetDirectionality('rtl');[m
[32m+[m[32m        $mpdf->SetTitle('purchase-'.$purchase->id);[m
[32m+[m[32m        $mpdf->WriteHTML($html);[m
[32m+[m
[32m+[m[32m        return response($mpdf->Output('', 'S'), 200, [[m
[32m+[m[32m            'Content-Type' => 'application/pdf',[m
[32m+[m[32m            'Content-Disposition' => (request()->boolean('dl') ? 'attachment' : 'inline').'; filename="purchase-'.$purchase->id.'.pdf"',[m
[32m+[m[32m        ]);[m
[32m+[m[32m    }[m
 }[m
[1mdiff --git a/app/Http/Controllers/SaleController.php b/app/Http/Controllers/SaleController.php[m
[1mindex 28afbd1..9dcb6ad 100644[m
[1m--- a/app/Http/Controllers/SaleController.php[m
[1m+++ b/app/Http/Controllers/SaleController.php[m
[36m@@ -38,4 +38,26 @@[m [mpublic function show(Sale $sale)[m
         $customer = Customer::withSum('sales', 'total')->withSum('payments', 'amount')->findOrFail($sale->customer_id);[m
         return view('sales.show', compact('sale', 'customer'));[m
     }[m
[32m+[m
[32m+[m[32m    public function pdf(Sale $sale)[m
[32m+[m[32m    {[m
[32m+[m[32m        $sale->load('items');[m
[32m+[m[32m        $customer = Customer::withSum('sales', 'total')->withSum('payments', 'amount')->findOrFail($sale->customer_id);[m
[32m+[m[32m        $html = view('sales.pdf', ['sale' => $sale, 'customer' => $customer])->render();[m
[32m+[m
[32m+[m[32m        \Illuminate\Support\Facades\File::ensureDirectoryExists(storage_path('app/mpdf'));[m
[32m+[m[32m        $mpdf = new \Mpdf\Mpdf([[m
[32m+[m[32m            'mode' => 'utf-8', 'format' => 'A4', 'default_font' => 'dejavusans',[m
[32m+[m[32m            'margin_top' => 14, 'margin_bottom' => 14, 'margin_left' => 14, 'margin_right' => 14,[m
[32m+[m[32m            'tempDir' => storage_path('app/mpdf'),[m
[32m+[m[32m        ]);[m
[32m+[m[32m        $mpdf->SetDirectionality('rtl');[m
[32m+[m[32m        $mpdf->SetTitle('invoice-'.$sale->id);[m
[32m+[m[32m        $mpdf->WriteHTML($html);[m
[32m+[m
[32m+[m[32m        return response($mpdf->Output('', 'S'), 200, [[m
[32m+[m[32m            'Content-Type' => 'application/pdf',[m
[32m+[m[32m            'Content-Disposition' => (request()->boolean('dl') ? 'attachment' : 'inline').'; filename="invoice-'.$sale->id.'.pdf"',[m
[32m+[m[32m        ]);[m
[32m+[m[32m    }[m
 }[m
[1mdiff --git a/composer.json b/composer.json[m
[1mindex ffcbbef..8593b68 100644[m
[1m--- a/composer.json[m
[1m+++ b/composer.json[m
[36m@@ -9,6 +9,7 @@[m
         "php": "^8.2",[m
         "laravel/framework": "^12.0",[m
         "laravel/tinker": "^2.10.1",[m
[32m+[m[32m        "mpdf/mpdf": "^8.3",[m
         "phpoffice/phpspreadsheet": "^5.11"[m
     },[m
     "require-dev": {[m
[1mdiff --git a/composer.lock b/composer.lock[m
[1mindex fd4bc61..e4214a4 100644[m
[1m--- a/composer.lock[m
[1m+++ b/composer.lock[m
[36m@@ -4,7 +4,7 @@[m
         "Read more about it at https://getcomposer.org/doc/01-basic-usage.md#installing-dependencies",[m
         "This file is @generated automatically"[m
     ],[m
[31m-    "content-hash": "5819ce74d214eeb52d3e401a960540aa",[m
[32m+[m[32m    "content-hash": "6e698570065b2af49fb20126c559fd5d",[m
     "packages": [[m
         {[m
             "name": "brick/math",[m
[36m@@ -2394,6 +2394,240 @@[m
             ],[m
             "time": "2026-11-16T10:43:05+00:00"[m
         },[m
[32m+[m[32m        {[m
[32m+[m[32m            "name": "mpdf/mpdf",[m
[32m+[m[32m            "version": "v8.3.1",[m
[32m+[m[32m            "source": {[m
[32m+[m[32m                "type": "git",[m
[32m+[m[32m                "url": "https://github.com/mpdf/mpdf.git",[m
[32m+[m[32m                "reference": "2a454ec334109911fdb323a284c19dbf3f049810"[m
[32m+[m[32m            },[m
[32m+[m[32m            "dist": {[m
[32m+[m[32m                "type": "zip",[m
[32m+[m[32m                "url": "https://api.github.com/repos/mpdf/mpdf/zipball/2a454ec334109911fdb323a284c19dbf3f049810",[m
[32m+[m[32m                "reference": "2a454ec334109911fdb323a284c19dbf3f049810",[m
[32m+[m[32m                "shasum": ""[m
[32m+[m[32m            },[m
[32m+[m[32m            "require": {[m
[32m+[m[32m                "ext-gd": "*",[m
[32m+[m[32m                "ext-mbstring": "*",[m
[32m+[m[32m                "mpdf/psr-http-message-shim": "^1.0 || ^2.0",[m
[32m+[m[32m                "mpdf/psr-log-aware-trait": "^2.0 || ^3.0",[m
[32m+[m[32m                "myclabs/deep-copy": "^1.7",[m
[32m+[m[32m                "paragonie/random_compat": "^1.4|^2.0|^9.99.99",[m
[32m+[m[32m                "php": "^5.6 || ^7.0 || ~8.0.0 || ~8.1.0 || ~8.2.0 || ~8.3.0 || ~8.4.0 || ~8.5.0",[m
[32m+[m[32m                "psr/http-message": "^1.0 || ^2.0",[m
[32m+[m[32m                "psr/log": "^1.0 || ^2.0 || ^3.0",[m
[32m+[m[32m                "setasign/fpdi": "^2.1"[m
[32m+[m[32m            },[m
[32m+[m[32m            "require-dev": {[m
[32m+[m[32m                "mockery/mockery": "^1.3.0",[m
[32m+[m[32m                "mpdf/qrcode": "^1.1.0",[m
[32m+[m[32m                "squizlabs/php_codesniffer": "^3.5.0",[m
[32m+[m[32m                "tracy/tracy": "~2.5",[m
[32m+[m[32m                "yoast/phpunit-polyfills": "^1.0"[m
[32m+[m[32m            },[m
[32m+[m[32m            "suggest": {[m
[32m+[m[32m                "ext-bcmath": "Needed for generation of some types of barcodes",[m
[32m+[m[32m                "ext-imagick": "Needed if developing the Mpdf library",[m
[32m+[m[32m                "ext-xml": "Needed mainly for SVG manipulation",[m
[32m+[m[32m                "ext-zlib": "Needed for compression of embedded resources, such as fonts"[m
[32m+[m[32m            },[m
[32m+[m[32m            "type": "library",[m
[32m+[m[32m            "autoload": {[m
[32m+[m[32m                "files": [[m
[32m+[m[32m                    "src/functions.php"[m
[32m+[m[32m                ],[m
[32m+[m[32m                "psr-4": {[m
[32m+[m[32m                    "Mpdf\\": "src/"[m
[32m+[m[32m                }[m
[32m+[m[32m            },[m
[32m+[m[32m            "notification-url": "https://packagist.org/downloads/",[m
[32m+[m[32m            "license": [[m
[32m+[m[32m                "GPL-2.0-only"[m
[32m+[m[32m            ],[m
[32m+[m[32m            "authors": [[m
[32m+[m[32m                {[m
[32m+[m[32m                    "name": "Matěj Humpál",[m
[32m+[m[32m                    "role": "Developer, maintainer"[m
[32m+[m[32m                },[m
[32m+[m[32m                {[m
[32m+[m[32m                    "name": "Ian Back",[m
[32m+[m[32m                    "role": "Developer (retired)"[m
[32m+[m[32m                }[m
[32m+[m[32m            ],[m
[32m+[m[32m            "description": "PHP library generating PDF files from UTF-8 encoded HTML",[m
[32m+[m[32m            "homepage": "https://mpdf.github.io",[m
[32m+[m[32m            "keywords": [[m
[32m+[m[32m                "pdf",[m
[32m+[m[32m                "php",[m
[32m+[m[32m                "utf-8"[m
[32m+[m[32m            ],[m
[32m+[m[32m            "support": {[m
[32m+[m[32m                "docs": "https://mpdf.github.io",[m
[32m+[m[32m                "issues": "https://github.com/mpdf/mpdf/issues",[m
[32m+[m[32m                "source": "https://github.com/mpdf/mpdf"[m
[32m+[m[32m            },[m
[32m+[m[32m            "funding": [[m
[32m+[m[32m                {[m
[32m+[m[32m                    "url": "https://www.paypal.me/mpdf",[m
[32m+[m[32m                    "type": "custom"[m
[32m+[m[32m                }[m
[32m+[m[32m            ],[m
[32m+[m[32m            "time": "2026-03-11T10:58:44+00:00"[m
[32m+[m[32m        },[m
[32m+[m[32m        {[m
[32m+[m[32m            "name": "mpdf/psr-http-message-shim",[m
[32m+[m[32m            "version": "1.0.0",[m
[32m+[m[32m            "source": {[m
[32m+[m[32m                "type": "git",[m
[32m+[m[32m                "url": "https://github.com/mpdf/psr-http-message-shim.git",[m
[32m+[m[32m                "reference": "3206e6b80b6d2479e148ee497e9f2bebadc919db"[m
[32m+[m[32m            },[m
[32m+[m[32m            "dist": {[m
[32m+[m[32m                "type": "zip",[m
[32m+[m[32m                "url": "https://api.github.com/repos/mpdf/psr-http-message-shim/zipball/3206e6b80b6d2479e148ee497e9f2bebadc919db",[m
[32m+[m[32m                "reference": "3206e6b80b6d2479e148ee497e9f2bebadc919db",[m
[32m+[m[32m                "shasum": ""[m
[32m+[m[32m            },[m
[32m+[m[32m            "require": {[m
[32m+[m[32m                "psr/http-message": "^1.0"[m
[32m+[m[32m            },[m
[32m+[m[32m            "type": "library",[m
[32m+[m[32m            "autoload": {[m
[32m+[m[32m                "psr-4": {[m
[32m+[m[32m                    "Mpdf\\PsrHttpMessageShim\\": "src/"[m
[32m+[m[32m                }[m
[32m+[m[32m            },[m
[32m+[m[32m            "notification-url": "https://packagist.org/downloads/",[m
[32m+[m[32m            "license": [[m
[32m+[m[32m                "MIT"[m
[32m+[m[32m            ],[m
[32m+[m[32m            "authors": [[m
[32m+[m[32m                {[m
[32m+[m[32m                    "name": "Mark Dorison",[m
[32m+[m[32m                    "email": "mark@chromatichq.com"[m
[32m+[m[32m                },[m
[32m+[m[32m                {[m
[32m+[m[32m                    "name": "Kristofer Widholm",[m
[32m+[m[32m                    "email": "kristofer@chromatichq.com"[m
[32m+[m[32m                },[m
[32m+[m[32m                {[m
[32m+[m[32m                    "name": "Nigel Cunningham",[m
[32m+[m[32m                    "email": "nigel.cunningham@technocrat.com.au"[m
[32m+[m[32m                }[m
[32m+[m[32m            ],[m
[32m+[m[32m            "description": "Shim to allow support of different psr/message versions.",[m
[32m+[m[32m            "support": {[m
[32m+[m[32m                "issues": "https://github.com/mpdf/psr-http-message-shim/issues",[m
[32m+[m[32m                "source": "https://github.com/mpdf/psr-http-message-shim/tree/1.0.0"[m
[32m+[m[32m            },[m
[32m+[m[32m            "time": "2023-09-01T05:59:47+00:00"[m
[32m+[m[32m        },[m
[32m+[m[32m        {[m
[32m+[m[32m            "name": "mpdf/psr-log-aware-trait",[m
[32m+[m[32m            "version": "v3.0.0",[m
[32m+[m[32m            "source": {[m
[32m+[m[32m                "type": "git",[m
[32m+[m[32m                "url": "https://github.com/mpdf/psr-log-aware-trait.git",[m
[32m+[m[32m                "reference": "a633da6065e946cc491e1c962850344bb0bf3e78"[m
[32m+[m[32m            },[m
[32m+[m[32m            "dist": {[m
[32m+[m[32m                "type": "zip",[m
[32m+[m[32m                "url": "https://api.github.com/repos/mpdf/psr-log-aware-trait/zipball/a633da6065e946cc491e1c962850344bb0bf3e78",[m
[32m+[m[32m                "reference": "a633da6065e946cc491e1c962850344bb0bf3e78",[m
[32m+[m[32m                "shasum": ""[m
[32m+[m[32m            },[m
[32m+[m[32m            "require": {[m
[32m+[m[32m                "psr/log": "^3.0"[m
[32m+[m[32m            },[m
[32m+[m[32m            "type": "library",[m
[32m+[m[32m            "autoload": {[m
[32m+[m[32m                "psr-4": {[m
[32m+[m[32m                    "Mpdf\\PsrLogAwareTrait\\": "src/"[m
[32m+[m[32m                }[m
[32m+[m[32m            },[m
[32m+[m[32m            "notification-url": "https://packagist.org/downloads/",[m
[32m+[m[32m            "license": [[m
[32m+[m[32m                "MIT"[m
[32m+[m[32m            ],[m
[32m+[m[32m            "authors": [[m
[32m+[m[32m                {[m
[32m+[m[32m                    "name": "Mark Dorison",[m
[32m+[m[32m                    "email": "mark@chromatichq.com"[m
[32m+[m[32m                },[m
[32m+[m[32m                {[m
[32m+[m[32m                    "name": "Kristofer Widholm",[m
[32m+[m[32m                    "email": "kristofer@chromatichq.com"[m
[32m+[m[32m                }[m
[32m+[m[32m            ],[m
[32m+[m[32m            "description": "Trait to allow support of different psr/log versions.",[m
[32m+[m[32m            "support": {[m
[32m+[m[32m                "issues": "https://github.com/mpdf/psr-log-aware-trait/issues",[m
[32m+[m[32m                "source": "https://github.com/mpdf/psr-log-aware-trait/tree/v3.0.0"[m
[32m+[m[32m            },[m
[32m+[m[32m            "time": "2023-05-03T06:19:36+00:00"[m
[32m+[m[32m        },[m
[32m+[m[32m        {[m
[32m+[m[32m            "name": "myclabs/deep-copy",[m
[32m+[m[32m            "version": "1.14.0",[m
[32m+[m[32m            "source": {[m
[32m+[m[32m                "type": "git",[m
[32m+[m[32m                "url": "https://github.com/myclabs/DeepCopy.git",[m
[32m+[m[32m                "reference": "8680aa248f8e07bc8fb43f56f0f5fc77a0c96aae"[m
[32m+[m[32m            },[m
[32m+[m[32m            "dist": {[m
[32m+[m[32m                "type": "zip",[m
[32m+[m[32m                "url": "https://api.github.com/repos/myclabs/DeepCopy/zipball/8680aa248f8e07bc8fb43f56f0f5fc77a0c96aae",[m
[32m+[m[32m                "reference": "8680aa248f8e07bc8fb43f56f0f5fc77a0c96aae",[m
[32m+[m[32m                "shasum": ""[m
[32m+[m[32m            },[m
[32m+[m[32m            "require": {[m
[32m+[m[32m                "php": "^8.0"[m
[32m+[m[32m            },[m
[32m+[m[32m            "conflict": {[m
[32m+[m[32m                "doctrine/collections": "<1.6.8",[m
[32m+[m[32m                "doctrine/common": "<2.13.3 || >=3 <3.2.2"[m
[32m+[m[32m            },[m
[32m+[m[32m            "require-dev": {[m
[32m+[m[32m                "doctrine/collections": "^1.6.8",[m
[32m+[m[32m                "doctrine/common": "^2.13.3 || ^3.2.2",[m
[32m+[m[32m                "phpspec/prophecy": "^1.10",[m
[32m+[m[32m                "phpunit/phpunit": "^7.5.20 || ^8.5.23 || ^9.5.13"[m
[32m+[m[32m            },[m
[32m+[m[32m            "type": "library",[m
[32m+[m[32m            "autoload": {[m
[32m+[m[32m                "files": [[m
[32m+[m[32m                    "src/DeepCopy/deep_copy.php"[m
[32m+[m[32m                ],[m
[32m+[m[32m                "psr-4": {[m
[32m+[m[32m                    "DeepCopy\\": "src/DeepCopy/"[m
[32m+[m[32m                }[m
[32m+[m[32m            },[m
[32m+[m[32m            "notification-url": "https://packagist.org/downloads/",[m
[32m+[m[32m            "license": [[m
[32m+[m[32m                "MIT"[m
[32m+[m[32m            ],[m
[32m+[m[32m            "description": "Create deep copies (clones) of your objects",[m
[32m+[m[32m            "keywords": [[m
[32m+[m[32m                "clone",[m
[32m+[m[32m                "copy",[m
[32m+[m[32m                "duplicate",[m
[32m+[m[32m                "object",[m
[32m+[m[32m                "object graph"[m
[32m+[m[32m            ],[m
[32m+[m[32m            "support": {[m
[32m+[m[32m                "issues": "https://github.com/myclabs/DeepCopy/issues",[m
[32m+[m[32m                "source": "https://github.com/myclabs/DeepCopy/tree/1.14.0"[m
[32m+[m[32m            },[m
[32m+[m[32m            "funding": [[m
[32m+[m[32m                {[m
[32m+[m[32m                    "url": "https://github.com/mnapoli",[m
[32m+[m[32m                    "type": "github"[m
[32m+[m[32m                }[m
[32m+[m[32m            ],[m
[32m+[m[32m            "time": "2026-08-11T10:17:44+00:00"[m
[32m+[m[32m        },[m
         {[m
             "name": "myclabs/php-enum",[m
             "version": "1.8.5",[m
[36m@@ -2865,6 +3099,56 @@[m
             ],[m
             "time": "2026-11-07T03:57:16+00:00"[m
         },[m
[32m+[m[32m        {[m
[32m+[m[32m            "name": "paragonie/random_compat",[m
[32m+[m[32m            "version": "v9.99.100",[m
[32m+[m[32m            "source": {[m
[32m+[m[32m                "type": "git",[m
[32m+[m[32m                "url": "https://github.com/paragonie/random_compat.git",[m
[32m+[m[32m                "reference": "996434e5492cb4c3edcb9168db6fbb1359ef965a"[m
[32m+[m[32m            },[m
[32m+[m[32m            "dist": {[m
[32m+[m[32m                "type": "zip",[m
[32m+[m[32m                "url": "https://api.github.com/repos/paragonie/random_compat/zipball/996434e5492cb4c3edcb9168db6fbb1359ef965a",[m
[32m+[m[32m                "reference": "996434e5492cb4c3edcb9168db6fbb1359ef965a",[m
[32m+[m[32m                "shasum": ""[m
[32m+[m[32m            },[m
[32m+[m[32m            "require": {[m
[32m+[m[32m                "php": ">= 7"[m
[32m+[m[32m            },[m
[32m+[m[32m            "require-dev": {[m
[32m+[m[32m                "phpunit/phpunit": "4.*|5.*",[m
[32m+[m[32m                "vimeo/psalm": "^1"[m
[32m+[m[32m            },[m
[32m+[m[32m            "suggest": {[m
[32m+[m[32m                "ext-libsodium": "Provides a modern crypto API that can be used to generate random bytes."[m
[32m+[m[32m            },[m
[32m+[m[32m            "type": "library",[m
[32m+[m[32m            "notification-url": "https://packagist.org/downloads/",[m
[32m+[m[32m            "license": [[m
[32m+[m[32m                "MIT"[m
[32m+[m[32m            ],[m
[32m+[m[32m            "authors": [[m
[32m+[m[32m                {[m
[32m+[m[32m                    "name": "Paragon Initiative Enterprises",[m
[32m+[m[32m                    "email": "security@paragonie.com",[m
[32m+[m[32m                    "homepage": "https://paragonie.com"[m
[32m+[m[32m                }[m
[32m+[m[32m            ],[m
[32m+[m[32m            "description": "PHP 5.x polyfill for random_bytes() and random_int() from PHP 7",[m
[32m+[m[32m            "keywords": [[m
[32m+[m[32m                "csprng",[m
[32m+[m[32m                "polyfill",[m
[32m+[m[32m                "pseudorandom",[m
[32m+[m[32m                "random"[m
[32m+[m[32m            ],[m
[32m+[m[32m            "support": {[m
[32m+[m[32m                "email": "info@paragonie.com",[m
[32m+[m[32m                "issues": "https://github.com/paragonie/random_compat/issues",[m
[32m+[m[32m                "source": "https://github.com/paragonie/random_compat"[m
[32m+[m[32m            },[m
[32m+[m[32m            "time": "2020-10-15T08:29:30+00:00"[m
[32m+[m[32m        },[m
         {[m
             "name": "phpoffice/phpspreadsheet",[m
             "version": "5.11.0",[m
[36m@@ -3793,6 +4077,77 @@[m
             },[m
             "time": "2026-11-14T23:23:20+00:00"[m
         },[m
[32m+[m[32m        {[m
[32m+[m[32m            "name": "setasign/fpdi",[m
[32m+[m[32m            "version": "v2.6.10",[m
[32m+[m[32m            "source": {[m
[32m+[m[32m                "type": "git",[m
[32m+[m[32m                "url": "https://github.com/Setasign/FPDI.git",[m
[32m+[m[32m                "reference": "be29a9d43c64f06569c1075f181e43d829a3d5bb"[m
[32m+[m[32m            },[m
[32m+[m[32m            "dist": {[m
[32m+[m[32m                "type": "zip",[m
[32m+[m[32m                "url": "https://api.github.com/repos/Setasign/FPDI/zipball/be29a9d43c64f06569c1075f181e43d829a3d5bb",[m
[32m+[m[32m                "reference": "be29a9d43c64f06569c1075f181e43d829a3d5bb",[m
[32m+[m[32m                "shasum": ""[m
[32m+[m[32m            },[m
[32m+[m[32m            "require": {[m
[32m+[m[32m                "ext-zlib": "*",[m
[32m+[m[32m                "php": ">=7.2 <8.7"[m
[32m+[m[32m            },[m
[32m+[m[32m            "conflict": {[m
[32m+[m[32m                "setasign/tfpdf": "<1.31"[m
[32m+[m[32m            },[m
[32m+[m[32m            "require-dev": {[m
[32m+[m[32m                "phpunit/phpunit": "^8.5.52",[m
[32m+[m[32m                "setasign/fpdf": "^1.9.0",[m
[32m+[m[32m                "setasign/tfpdf": "~1.33",[m
[32m+[m[32m                "tecnickcom/tcpdf": "^6.8"[m
[32m+[m[32m            },[m
[32m+[m[32m            "suggest": {[m
[32m+[m[32m                "setasign/fpdf": "FPDI will extend this class but as it is also possible to use TCPDF or tFPDF as an alternative. There's no fixed dependency configured."[m
[32m+[m[32m            },[m
[32m+[m[32m            "type": "library",[m
[32m+[m[32m            "autoload": {[m
[32m+[m[32m                "psr-4": {[m
[32m+[m[32m                    "setasign\\Fpdi\\": "src/"[m
[32m+[m[32m                }[m
[32m+[m[32m            },[m
[32m+[m[32m            "notification-url": "https://packagist.org/downloads/",[m
[32m+[m[32m            "license": [[m
[32m+[m[32m                "MIT"[m
[32m+[m[32m            ],[m
[32m+[m[32m            "authors": [[m
[32m+[m[32m                {[m
[32m+[m[32m                    "name": "Jan Slabon",[m
[32m+[m[32m                    "email": "jan.slabon@setasign.com",[m
[32m+[m[32m                    "homepage": "https://www.setasign.com"[m
[32m+[m[32m                },[m
[32m+[m[32m                {[m
[32m+[m[32m                    "name": "Maximilian Kresse",[m
[32m+[m[32m                    "email": "maximilian.kresse@setasign.com",[m
[32m+[m[32m                    "homepage": "https://www.setasign.com"[m
[32m+[m[32m                }[m
[32m+[m[32m            ],[m
[32m+[m[32m            "description": "FPDI is a collection of PHP classes facilitating developers to read pages from existing PDF documents and use them as templates in FPDF. Because it is also possible to use FPDI with TCPDF, there are no fixed dependencies defined. Please see suggestions for packages which evaluates the dependencies automatically.",[m
[32m+[m[32m            "homepage": "https://www.setasign.com/fpdi",[m
[32m+[m[32m            "keywords": [[m
[32m+[m[32m                "fpdf",[m
[32m+[m[32m                "fpdi",[m
[32m+[m[32m                "pdf"[m
[32m+[m[32m            ],[m
[32m+[m[32m            "support": {[m
[32m+[m[32m                "issues": "https://github.com/Setasign/FPDI/issues",[m
[32m+[m[32m                "source": "https://github.com/Setasign/FPDI/tree/v2.6.10"[m
[32m+[m[32m            },[m
[32m+[m[32m            "funding": [[m
[32m+[m[32m                {[m
[32m+[m[32m                    "url": "https://tidelift.com/funding/github/packagist/setasign/fpdi",[m
[32m+[m[32m                    "type": "tidelift"[m
[32m+[m[32m                }[m
[32m+[m[32m            ],[m
[32m+[m[32m            "time": "2026-11-09T10:58:35+00:00"[m
[32m+[m[32m        },[m
         {[m
             "name": "symfony/clock",[m
             "version": "v7.4.21",[m
[36m@@ -7084,66 +7439,6 @@[m
             },[m
             "time": "2026-08-19T19:37:52+00:00"[m
         },[m
[31m-        {[m
[31m-            "name": "myclabs/deep-copy",[m
[31m-            "version": "1.14.0",[m
[31m-            "source": {[m
[31m-                "type": "git",[m
[31m-                "url": "https://github.com/myclabs/DeepCopy.git",[m
[31m-                "reference": "8680aa248f8e07bc8fb43f56f0f5fc77a0c96aae"[m
[31m-            },[m
[31m-            "dist": {[m
[31m-                "type": "zip",[m
[31m-                "url": "https://api.github.com/repos/myclabs/DeepCopy/zipball/8680aa248f8e07bc8fb43f56f0f5fc77a0c96aae",[m
[31m-                "reference": "8680aa248f8e07bc8fb43f56f0f5fc77a0c96aae",[m
[31m-                "shasum": ""[m
[31m-            },[m
[31m-            "require": {[m
[31m-                "php": "^8.0"[m
[31m-            },[m
[31m-            "conflict": {[m
[31m-                "doctrine/collections": "<1.6.8",[m
[31m-                "doctrine/common": "<2.13.3 || >=3 <3.2.2"[m
[31m-            },[m
[31m-            "require-dev": {[m
[31m-                "doctrine/collections": "^1.6.8",[m
[31m-                "doctrine/common": "^2.13.3 || ^3.2.2",[m
[31m-                "phpspec/prophecy": "^1.10",[m
[31m-                "phpunit/phpunit": "^7.5.20 || ^8.5.23 || ^9.5.13"[m
[31m-            },[m
[31m-            "type": "library",[m
[31m-            "autoload": {[m
[31m-                "files": [[m
[31m-                    "src/DeepCopy/deep_copy.php"[m
[31m-                ],[m
[31m-                "psr-4": {[m
[31m-                    "DeepCopy\\": "src/DeepCopy/"[m
[31m-                }[m
[31m-            },[m
[31m-            "notification-url": "https://packagist.org/downloads/",[m
[31m-            "license": [[m
[31m-                "MIT"[m
[31m-            ],[m
[31m-            "description": "Create deep copies (clones) of your objects",[m
[31m-            "keywords": [[m
[31m-                "clone",[m
[31m-                "copy",[m
[31m-                "duplicate",[m
[31m-                "object",[m
[31m-                "object graph"[m
[31m-            ],[m
[31m-            "support": {[m
[31m-                "issues": "https://github.com/myclabs/DeepCopy/issues",[m
[31m-                "source": "https://github.com/myclabs/DeepCopy/tree/1.14.0"[m
[31m-            },[m
[31m-            "funding": [[m
[31m-                {[m
[31m-                    "url": "https://github.com/mnapoli",[m
[31m-                    "type": "github"[m
[31m-                }[m
[31m-            ],[m
[31m-            "time": "2026-08-11T10:17:44+00:00"[m
[31m-        },[m
         {[m
             "name": "nunomaduro/collision",[m
             "version": "v8.9.6",[m
[1mdiff --git a/resources/views/purchases/show.blade.php b/resources/views/purchases/show.blade.php[m
[1mindex cca40f9..fb04ebf 100644[m
[1m--- a/resources/views/purchases/show.blade.php[m
[1m+++ b/resources/views/purchases/show.blade.php[m
[36m@@ -12,11 +12,13 @@[m
 @endphp[m
 <div class="d-flex flex-wrap gap-2 mb-3 noprint">[m
   <button onclick="window.print()" class="btn btn-main">طباعة</button>[m
[32m+[m[32m  <button type="button" id="pdfShare" class="btn btn-outline-dark">مشاركة PDF</button>[m
[32m+[m[32m  <a href="{{ route('purchases.pdf', ['purchase' => $purchase->id, 'dl' => 1]) }}" class="btn btn-outline-secondary">تحميل PDF</a>[m
   <a href="{{ route('suppliers.show', $supplier) }}" class="btn btn-outline-dark">كشف حساب المورد</a>[m
   <a href="{{ route('purchases.create', ['supplier' => $supplier->id]) }}" class="btn btn-outline-secondary">فاتورة شراء جديدة لنفس المورد</a>[m
 </div>[m
 [m
[31m-<div class="panel">[m
[32m+[m[32m<div class="panel" id="invoice">[m
   <div class="inv-head d-flex flex-wrap justify-content-between gap-3">[m
     <div>[m
       <div class="muted">فاتورة شراء</div>[m
[36m@@ -56,4 +58,26 @@[m
     @endif[m
   </div>[m
 </div>[m
[32m+[m
[32m+[m[32m<script>[m
[32m+[m[32m(() => {[m
[32m+[m[32m  const url = "{{ route('purchases.pdf', $purchase) }}", name = 'purchase-{{ $purchase->id }}.pdf', btn = document.getElementById('pdfShare');[m
[32m+[m[32m  // نجهّز الملف مسبقاً ليكون زر المشاركة فورياً (بعض الجوالات تشترط أن تأتي المشاركة مباشرة بعد اللمس)[m
[32m+[m[32m  let pending = null;[m
[32m+[m[32m  const getBlob = () => pending || (pending = fetch(url, { credentials: 'same-origin' })[m
[32m+[m[32m    .then(r => { if (!r.ok) throw new Error(r.status); return r.blob(); }).catch(e => { pending = null; throw e; }));[m
[32m+[m[32m  window.addEventListener('load', () => getBlob().catch(() => {}));[m
[32m+[m[32m  btn.onclick = async () => {[m
[32m+[m[32m    const t = btn.textContent; btn.disabled = true; btn.textContent = 'جارٍ التجهيز…';[m
[32m+[m[32m    try {[m
[32m+[m[32m      const blob = await getBlob(), file = new File([blob], name, { type: 'application/pdf' });[m
[32m+[m[32m      if (navigator.canShare && navigator.canShare({ files: [file] })) {[m
[32m+[m[32m        try { await navigator.share({ files: [file], title: name }); }[m
[32m+[m[32m        catch (e) { if (e.name === 'NotAllowedError') location.href = url + '?dl=1'; else throw e; }[m
[32m+[m[32m      } else location.href = url + '?dl=1';[m
[32m+[m[32m    } catch (e) { if (e.name !== 'AbortError') alert('تعذّر إنشاء ملف PDF. جرّب زر تحميل PDF.'); }[m
[32m+[m[32m    finally { btn.disabled = false; btn.textContent = t; }[m
[32m+[m[32m  };[m
[32m+[m[32m})();[m
[32m+[m[32m</script>[m
 @endsection[m
[1mdiff --git a/resources/views/sales/show.blade.php b/resources/views/sales/show.blade.php[m
[1mindex 92040be..a12b981 100644[m
[1m--- a/resources/views/sales/show.blade.php[m
[1m+++ b/resources/views/sales/show.blade.php[m
[36m@@ -12,11 +12,13 @@[m
 @endphp[m
 <div class="d-flex flex-wrap gap-2 mb-3 noprint">[m
   <button onclick="window.print()" class="btn btn-main">طباعة</button>[m
[32m+[m[32m  <button type="button" id="pdfShare" class="btn btn-outline-dark">مشاركة PDF</button>[m
[32m+[m[32m  <a href="{{ route('sales.pdf', ['sale' => $sale->id, 'dl' => 1]) }}" class="btn btn-outline-secondary">تحميل PDF</a>[m
   <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-dark">كشف حساب العميل</a>[m
   <a href="{{ route('sales.create', ['customer' => $customer->id]) }}" class="btn btn-outline-secondary">فاتورة جديدة لنفس العميل</a>[m
 </div>[m
 [m
[31m-<div class="panel">[m
[32m+[m[32m<div class="panel" id="invoice">[m
   <div class="inv-head d-flex flex-wrap justify-content-between gap-3">[m
     <div>[m
       <div class="muted">فاتورة بيع آجل</div>[m
[36m@@ -55,4 +57,26 @@[m
     @endif[m
   </div>[m
 </div>[m
[32m+[m
[32m+[m[32m<script>[m
[32m+[m[32m(() => {[m
[32m+[m[32m  const url = "{{ route('sales.pdf', $sale) }}", name = 'invoice-{{ $sale->id }}.pdf', btn = document.getElementById('pdfShare');[m
[32m+[m[32m  // نجهّز الملف مسبقاً ليكون زر المشاركة فورياً (بعض الجوالات تشترط أن تأتي المشاركة مباشرة بعد اللمس)[m
[32m+[m[32m  let pending = null;[m
[32m+[m[32m  const getBlob = () => pending || (pending = fetch(url, { credentials: 'same-origin' })[m
[32m+[m[32m    .then(r => { if (!r.ok) throw new Error(r.status); return r.blob(); }).catch(e => { pending = null; throw e; }));[m
[32m+[m[32m  window.addEventListener('load', () => getBlob().catch(() => {}));[m
[32m+[m[32m  btn.onclick = async () => {[m
[32m+[m[32m    const t = btn.textContent; btn.disabled = true; btn.textContent = 'جارٍ التجهيز…';[m
[32m+[m[32m    try {[m
[32m+[m[32m      const blob = await getBlob(), file = new File([blob], name, { type: 'application/pdf' });[m
[32m+[m[32m      if (navigator.canShare && navigator.canShare({ files: [file] })) {[m
[32m+[m[32m        try { await navigator.share({ files: [file], title: name }); }[m
[32m+[m[32m        catch (e) { if (e.name === 'NotAllowedError') location.href = url + '?dl=1'; else throw e; }[m
[32m+[m[32m      } else location.href = url + '?dl=1';[m
[32m+[m[32m    } catch (e) { if (e.name !== 'AbortError') alert('تعذّر إنشاء ملف PDF. جرّب زر تحميل PDF.'); }[m
[32m+[m[32m    finally { btn.disabled = false; btn.textContent = t; }[m
[32m+[m[32m  };[m
[32m+[m[32m})();[m
[32m+[m[32m</script>[m
 @endsection[m
[1mdiff --git a/routes/web.php b/routes/web.php[m
[1mindex d247e47..84839b4 100644[m
[1m--- a/routes/web.php[m
[1m+++ b/routes/web.php[m
[36m@@ -11,6 +11,7 @@[m
 Route::get('sales/create', [SaleController::class, 'create'])->name('sales.create');[m
 Route::post('sales', [SaleController::class, 'store'])->name('sales.store');[m
 Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');[m
[32m+[m[32mRoute::get('sales/{sale}/pdf', [SaleController::class, 'pdf'])->name('sales.pdf');[m
 Route::get('payments/create', [PaymentController::class, 'create'])->name('payments.create');[m
 Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');[m
 [m
[36m@@ -18,5 +19,6 @@[m
 Route::get('purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');[m
 Route::post('purchases', [PurchaseController::class, 'store'])->name('purchases.store');[m
 Route::get('purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');[m
[32m+[m[32mRoute::get('purchases/{purchase}/pdf', [PurchaseController::class, 'pdf'])->name('purchases.pdf');[m
 Route::get('supplier-payments/create', [SupplierPaymentController::class, 'create'])->name('supplier-payments.create');[m
 Route::post('supplier-payments', [SupplierPaymentController::class, 'store'])->name('supplier-payments.store');[m
