<?php
namespace App\Http\Controllers;
use App\Services\Backup;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    private function path(string $file): string
    {
        abort_unless(preg_match('/^[A-Za-z0-9_\-\.]+\.sqlite$/', $file), 404);
        $p = Backup::dir().DIRECTORY_SEPARATOR.$file;
        abort_unless(is_file($p), 404);
        return $p;
    }

    public function index(Request $r)
    {
        $db = Backup::dbPath();
        return view('backups.index', [
            'backups' => Backup::all(), 'supported' => Backup::supported(), 'dbName' => $db ? basename($db) : null,
            'dbSize' => $db && is_file($db) ? filesize($db) : 0, 'last' => Backup::lastTime(), 'extra' => Backup::extraStatus(),
            'restored' => $r->boolean('restored'),
        ]);
    }

    public function store()
    {
        try { Backup::create('manual'); }
        catch (\Throwable $e) { return back()->withErrors(['backup' => $e->getMessage()]); }
        return back()->with('ok', 'تم إنشاء النسخة الاحتياطية');
    }

    public function download(string $file)
    {
        return response()->download($this->path($file), $file);
    }

    public function destroy(string $file)
    {
        unlink($this->path($file));
        return back()->with('ok', 'تم حذف النسخة');
    }

    public function restore(string $file)
    {
        $p = $this->path($file);
        try { Backup::restore($p); }
        catch (\Throwable $e) { return back()->withErrors(['backup' => $e->getMessage()]); }
        return redirect()->route('backups.index', ['restored' => 1]);
    }

    public function restoreUpload(Request $r)
    {
        $r->validate(['db' => 'required|file']);
        try { Backup::restore($r->file('db')->getRealPath()); }
        catch (\Throwable $e) { return back()->withErrors(['backup' => $e->getMessage()]); }
        return redirect()->route('backups.index', ['restored' => 1]);
    }
}
