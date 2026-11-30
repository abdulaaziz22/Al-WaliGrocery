<?php
namespace App\Services;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

// النسخ الاحتياطي لقاعدة SQLite: نسخة متسقة (VACUUM INTO) مع نسخ إضافي اختياري واستعادة آمنة
class Backup
{
    public static function dir(): string
    {
        File::ensureDirectoryExists($d = storage_path('app/backups'));
        return $d;
    }

    public static function dbPath(): ?string
    {
        if (config('database.default') !== 'sqlite') return null;
        $p = config('database.connections.sqlite.database');
        if (! $p || $p === ':memory:') return null;
        return realpath($p) ?: (realpath(base_path($p)) ?: $p);
    }

    public static function supported(): bool { return self::dbPath() !== null && is_file(self::dbPath()); }

    public static function create(string $label = 'manual'): string
    {
        $src = self::dbPath();
        if (! $src || ! is_file($src)) throw new \RuntimeException('النسخ الاحتياطي مدعوم لقاعدة SQLite فقط.');
        $name = 'backup-'.now()->format('Y-m-d_His').'-'.$label.'.sqlite';
        $dest = self::dir().DIRECTORY_SEPARATOR.$name;
        try {
            DB::statement("VACUUM INTO '".str_replace("'", "''", $dest)."'");     // نسخة متسقة حتى أثناء الاستخدام
        } catch (\Throwable $e) {
            copy($src, $dest);                                                     // بديل عند عدم دعم VACUUM INTO
        }
        if (! is_file($dest) || filesize($dest) < 100) throw new \RuntimeException('تعذّر إنشاء ملف النسخة الاحتياطية.');
        self::mirror($dest);
        self::prune();
        return $name;
    }

    // نسخ إضافي إلى مجلد آخر إن كان مضبوطاً وقابلاً للكتابة
    private static function mirror(string $file): void
    {
        $extra = config('backup.extra_path');
        if ($extra && is_dir($extra) && is_writable($extra))
            @copy($file, rtrim($extra, '/\\').DIRECTORY_SEPARATOR.basename($file));
    }

    public static function extraStatus(): array
    {
        $extra = config('backup.extra_path');
        return ['path' => $extra, 'ok' => (bool) ($extra && is_dir($extra) && is_writable($extra))];
    }

    public static function all(): array
    {
        $rows = [];
        foreach (File::glob(self::dir().DIRECTORY_SEPARATOR.'*.sqlite') as $f) {
            $name = basename($f);
            $label = str_contains($name, '-before-restore') ? 'before-restore' : (str_contains($name, '-auto') ? 'auto' : 'manual');
            $rows[] = ['name' => $name, 'size' => filesize($f), 'time' => Carbon::createFromTimestamp(filemtime($f)), 'label' => $label, 'path' => $f];
        }
        usort($rows, fn ($a, $b) => $b['time']->timestamp <=> $a['time']->timestamp);
        return $rows;
    }

    public static function lastTime(): ?Carbon { return self::all()[0]['time'] ?? null; }

    // نسخة تلقائية إن مضى وقت كافٍ على آخر نسخة
    public static function autoIfDue(): void
    {
        if (! self::supported()) return;
        $last = self::lastTime();
        if (! $last || $last->lt(now()->subHours(max(1, (int) config('backup.every_hours', 24))))) self::create('auto');
    }

    private static function prune(): void
    {
        $auto = array_values(array_filter(self::all(), fn ($r) => $r['label'] === 'auto'));
        foreach (array_slice($auto, max(1, (int) config('backup.keep', 30))) as $r) @unlink($r['path']);
    }

    // نتحقق أن الملف قاعدة بيانات هذا البرنامج وسليمة قبل أن نستبدل بها الحالية
    public static function validate(string $path): void
    {
        if (! is_file($path) || file_get_contents($path, false, null, 0, 16) !== "SQLite format 3\0")
            throw new \RuntimeException('الملف ليس قاعدة بيانات SQLite صالحة.');
        try {
            $pdo = new \PDO('sqlite:'.$path);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            if ($pdo->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') throw new \RuntimeException('الملف تالف (فشل فحص السلامة).');
            $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(\PDO::FETCH_COLUMN);
            $pdo = null;
        } catch (\PDOException $e) {
            throw new \RuntimeException('تعذّر فتح الملف كقاعدة بيانات.');
        }
        foreach (['customers', 'products', 'sales'] as $t)
            if (! in_array($t, $tables, true)) throw new \RuntimeException('الملف لا يحتوي بيانات هذا البرنامج.');
    }

    public static function restore(string $source): void
    {
        $dest = self::dbPath();
        if (! $dest) throw new \RuntimeException('الاستعادة مدعومة لقاعدة SQLite فقط.');
        self::validate($source);
        self::create('before-restore');                  // نسخة أمان بالبيانات الحالية قبل أي استبدال
        DB::disconnect();
        @unlink($dest.'-wal'); @unlink($dest.'-shm');
        if (! copy($source, $dest)) throw new \RuntimeException('تعذّر استبدال ملف قاعدة البيانات (قد يكون مقفلاً من برنامج آخر).');
        try { Artisan::call('migrate', ['--force' => true]); } catch (\Throwable $e) {}   // ترقية نسخة قديمة لهيكل الجداول الحالي
    }
}
