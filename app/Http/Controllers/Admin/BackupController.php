<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class BackupController extends Controller
{
    private function authorizeBackupAccess(): void
    {
        abort_unless(
            in_array(Auth::user()?->role, ['admin', 'clerk']),
            403,
            'คุณไม่มีสิทธิ์เข้าถึงระบบสำรองข้อมูล'
        );
    }

    private function backupDirectory(): string
    {
        return config('backup.backup.name', 'laravel-backup');
    }

    /**
     * แสดงรายการไฟล์สำรองข้อมูลทั้งหมด
     */
    public function index()
    {
        $this->authorizeBackupAccess();

        $disk = Storage::disk('local');
        $files = $disk->files($this->backupDirectory());

        $backups = collect($files)
            ->filter(fn ($f) => str_ends_with($f, '.zip'))
            ->map(fn ($f) => [
                'name'          => basename($f),
                'size'          => round($disk->size($f) / 1024 / 1024, 2),
                'last_modified' => $disk->lastModified($f),
                'created_at'    => date('d/m/Y H:i:s', $disk->lastModified($f)),
            ])
            ->sortByDesc('last_modified')
            ->values();

        return Inertia::render('Admin/Backup/Index', [
            'backups'      => $backups,
            'latestBackup' => $backups->first(),
        ]);
    }

    /**
     * สั่งสำรองข้อมูล (ทั้งหมด หรือ เฉพาะฐานข้อมูล)
     */
    public function run(Request $request)
    {
        $this->authorizeBackupAccess();

        $onlyDb = $request->boolean('only_db');

        try {
            $params = ['--disable-notifications' => true];
            if ($onlyDb) {
                $params['--only-db'] = true;
            }
            if (PHP_OS_FAMILY === 'Windows') {
                $sysRoot = getenv('SystemRoot') ?: ($_SERVER['SystemRoot'] ?? 'C:\\Windows');
                $tempDir = getenv('TEMP') ?: ($_SERVER['TEMP'] ?? sys_get_temp_dir());
                foreach ([
                    'SystemRoot' => $sysRoot,
                    'WINDIR'     => $sysRoot,
                    'TEMP'       => $tempDir,
                    'TMP'        => $tempDir,
                ] as $key => $val) {
                    putenv("{$key}={$val}");
                    $_ENV[$key] = $val;
                    $_SERVER[$key] = $val;
                }
            }
            $exitCode = Artisan::call('backup:run', $params);

            if ($exitCode !== 0) {
                return redirect()
                    ->route('admin.backup.index')
                    ->with('error', 'สำรองข้อมูลไม่สำเร็จ: ' . trim(Artisan::output()))
                    ->setStatusCode(303);
            }

            return redirect()
                ->route('admin.backup.index')
                ->with('success', $onlyDb ? 'สำรองฐานข้อมูลเรียบร้อยแล้ว' : 'สำรองข้อมูลทั้งหมด (DB + ไฟล์) เรียบร้อยแล้ว')
                ->setStatusCode(303);
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.backup.index')
                ->with('error', 'เกิดข้อผิดพลาดในการสำรองข้อมูล: ' . $e->getMessage())
                ->setStatusCode(303);
        }
    }

    /**
     * ดาวน์โหลดไฟล์สำรองข้อมูล
     */
    public function download(Request $request)
    {
        $this->authorizeBackupAccess();

        $disk = Storage::disk('local');
        $dir = $this->backupDirectory();

        $requestedFile = $request->query('file');
        if ($requestedFile) {
            $target = $dir . '/' . basename($requestedFile);
            abort_unless($disk->exists($target), 404, 'ไม่พบไฟล์สำรองข้อมูล');
            return $disk->download($target);
        }

        $latest = collect($disk->files($dir))
            ->filter(fn ($f) => str_ends_with($f, '.zip'))
            ->sortDesc()
            ->first();

        abort_unless($latest, 404, 'ไม่พบไฟล์สำรองข้อมูล');

        return $disk->download($latest);
    }

    /**
     * ลบไฟล์สำรองข้อมูลเก่า
     */
    public function destroy(Request $request)
    {
        $this->authorizeBackupAccess();

        $request->validate([
            'file' => ['required', 'string'],
        ]);

        $disk = Storage::disk('local');
        $target = $this->backupDirectory() . '/' . basename($request->input('file'));

        abort_unless($disk->exists($target), 404, 'ไม่พบไฟล์สำรองข้อมูล');
        $disk->delete($target);

        return redirect()
            ->route('admin.backup.index')
            ->with('success', 'ลบไฟล์สำรองข้อมูลเรียบร้อยแล้ว')
            ->setStatusCode(303);
    }
}
