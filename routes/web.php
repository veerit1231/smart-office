<?php

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DocumentAttachmentController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentWorkflowController;
use App\Http\Controllers\ExternalDocumentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return redirect()->route('dashboard');
});

require __DIR__ . '/auth.php';

/*
|--------------------------------------------------------------------------
| Protected Routes (auth + active)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | 👤 Profile & Change Password
    |--------------------------------------------------------------------------
    */
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    /*
    |--------------------------------------------------------------------------
    | 📥 Incoming / External Documents (CLERK & ADMIN)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:clerk,admin')->group(function () {

        Route::get('/documents/incoming', [
            ExternalDocumentController::class,
            'index',
        ])->name('documents.incoming.index');

        Route::get('/documents/incoming/create', [
            ExternalDocumentController::class,
            'create',
        ])->name('documents.incoming.create');

        Route::post('/documents/incoming', [
            ExternalDocumentController::class,
            'store',
        ])->name('documents.incoming.store');
    });

    /*
    |--------------------------------------------------------------------------
    | 📄 Documents (Internal)
    |--------------------------------------------------------------------------
    */
    Route::get('/documents', fn () => redirect()->route('documents.index'));

    Route::get('/documents/index', [DocumentController::class, 'index'])
        ->name('documents.index');

    Route::get('/documents/create', [DocumentController::class, 'create'])
        ->name('documents.create');

    Route::post('/documents', [DocumentController::class, 'store'])
        ->name('documents.store');

    Route::get('/documents/{document}', [DocumentController::class, 'show'])
        ->whereNumber('document')
        ->name('documents.show');

    Route::get('/documents/{document}/edit', [DocumentController::class, 'edit'])
        ->whereNumber('document')
        ->name('documents.edit');

    Route::put('/documents/{document}', [DocumentController::class, 'update'])
        ->whereNumber('document')
        ->name('documents.update');

    Route::patch('/documents/{document}/title', [DocumentController::class, 'updateTitle'])
        ->whereNumber('document')
        ->middleware('admin')
        ->name('documents.update-title');

    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])
        ->whereNumber('document')
        ->name('documents.destroy');

    /*
    |--------------------------------------------------------------------------
    | 📎 Private File Serving & Attachments
    |--------------------------------------------------------------------------
    */
    Route::get('/documents/{document}/file', [
        DocumentAttachmentController::class,
        'showMainFile',
    ])->whereNumber('document')->name('documents.file');

    Route::post('/documents/{document}/attachments', [
        DocumentAttachmentController::class,
        'store',
    ])->whereNumber('document')->name('documents.attachments.store');

    Route::get('/documents/{document}/attachments/{attachment}', [
        DocumentAttachmentController::class,
        'show',
    ])->whereNumber(['document', 'attachment'])->name('documents.attachments.show');

    Route::delete('/documents/{document}/attachments/{attachment}', [
        DocumentAttachmentController::class,
        'destroy',
    ])->whereNumber(['document', 'attachment'])->name('documents.attachments.destroy');

    /*
    |--------------------------------------------------------------------------
    | 🔄 Workflow Actions
    |--------------------------------------------------------------------------
    */
    Route::post('/documents/{document}/submit-user', [
        DocumentWorkflowController::class,
        'submitFromUser',
    ])->whereNumber('document')->name('documents.submit-user');

    Route::post('/documents/{document}/submit', [
        DocumentWorkflowController::class,
        'submit',
    ])->whereNumber('document')->name('documents.submit');

    Route::post('/documents/{document}/approve', [
        DocumentWorkflowController::class,
        'approve',
    ])->whereNumber('document')->name('documents.approve');

    Route::post('/documents/{document}/reject', [
        DocumentWorkflowController::class,
        'reject',
    ])->whereNumber('document')->name('documents.reject');

    Route::post('/documents/{document}/distribute', [
        DocumentWorkflowController::class,
        'distribute',
    ])->whereNumber('document')->name('documents.distribute');

    Route::post('/documents/{document}/cancel', [
        DocumentWorkflowController::class,
        'cancel',
    ])->whereNumber('document')->middleware('admin')->name('documents.cancel');

    Route::post('/documents/{document}/acknowledge', [
        DocumentWorkflowController::class,
        'acknowledge',
    ])->whereNumber('document')->name('documents.acknowledge');

    /*
    |--------------------------------------------------------------------------
    | 🏢 Departments (master data - ADMIN เท่านั้น)
    |--------------------------------------------------------------------------
    */
    Route::resource('departments', DepartmentController::class)
        ->except(['show', 'create', 'edit'])
        ->middleware('admin');

    /*
    |--------------------------------------------------------------------------
    | 🗄️ Backup System (ADMIN และ CLERK/เจ้าหน้าที่ธุรการ)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin/backup')
        ->name('admin.backup.')
        ->middleware('role:admin,clerk')
        ->group(function () {
            Route::get('/', [BackupController::class, 'index'])->name('index');
            Route::post('/run', [BackupController::class, 'run'])->name('run');
            Route::get('/download', [BackupController::class, 'download'])->name('download');
            Route::delete('/delete', [BackupController::class, 'destroy'])->name('destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | 👤 Admin : User Management (ADMIN เท่านั้น)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('admin')
        ->group(function () {

            Route::get('/users', [UserController::class, 'index'])
                ->name('users.index');

            Route::patch('/users/{user}/toggle-status', [
                UserController::class,
                'toggleStatus',
            ])->name('users.toggle-status');

            Route::get('/users/create', [UserController::class, 'create'])
                ->name('users.create');

            Route::post('/users', [UserController::class, 'store'])
                ->name('users.store');

            Route::get('/users/{user}/edit', [UserController::class, 'edit'])
                ->name('users.edit');

            Route::put('/users/{user}', [UserController::class, 'update'])
                ->name('users.update');
        });

    /*
    |--------------------------------------------------------------------------
    | 🔔 Notifications
    |--------------------------------------------------------------------------
    */
    Route::post('/notifications/{id}/read', function ($id) {
        $notification = auth()->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        $notification->markAsRead();
        return back();
    })->name('notifications.read');

    Route::post('/notifications/read-all', function () {
        auth()->user()->unreadNotifications->markAsRead();
        return back();
    })->name('notifications.readAll');

    /*
    |--------------------------------------------------------------------------
    | 📊 Reports
    |--------------------------------------------------------------------------
    */
    Route::get('/reports/documents', [ReportController::class, 'documents'])
        ->name('reports.documents');

    Route::get('/reports/documents/export', [ReportController::class, 'exportCsv'])
        ->name('reports.documents.export');
});
