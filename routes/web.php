<?php

use App\Http\Controllers\AccessControlController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\RecycleBinController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\EquipmentImportController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InsightsController;
use App\Http\Controllers\IssueReportController;
use App\Http\Controllers\LabBookingController;
use App\Http\Controllers\MaintenanceTaskController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PreventiveScheduleController;
use App\Http\Controllers\SectionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
});

Route::middleware(['auth', 'active', 'password.changed'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password/change', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::put('/password/change', [AuthController::class, 'changePassword'])->middleware('throttle:10,1')->name('password.update');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::patch('/account/dashboard-prefs', [AccountController::class, 'dashboardPrefs'])->middleware('throttle:60,1')->name('account.dashboard-prefs');

    Route::get('/dashboard', DashboardController::class)->middleware('permission:dashboard,view')->name('dashboard');

    // Notifications (bell icon)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    // PDF / CSV downloads from each list page, and analytics
    Route::get('/exports/{type}', [ExportController::class, 'download'])->whereIn('type', ExportController::TYPES)->name('exports.download');
    Route::get('/insights', InsightsController::class)->middleware('permission:reports,view')->name('insights');

    // Equipment inventory + bulk import + QR labels
    Route::prefix('equipment')->name('equipment.')->group(function () {
        Route::get('/', [EquipmentController::class, 'index'])->middleware('permission:equipment,view')->name('index');
        Route::post('/', [EquipmentController::class, 'store'])->middleware('permission:equipment,create')->name('store');
        Route::get('/labels', [EquipmentController::class, 'labels'])->middleware('permission:equipment,view')->name('labels');

        Route::middleware('permission:equipment,create')->group(function () {
            Route::get('/import', [EquipmentImportController::class, 'create'])->name('import');
            Route::get('/import/template/{format?}', [EquipmentImportController::class, 'template'])->whereIn('format', ['xlsx', 'csv'])->name('import.template');
            Route::post('/import/preview', [EquipmentImportController::class, 'preview'])->name('import.preview');
            Route::post('/import/confirm', [EquipmentImportController::class, 'confirm'])->name('import.confirm');
            Route::post('/import/cancel', [EquipmentImportController::class, 'cancel'])->name('import.cancel');
        });

        Route::get('/{equipment}', [EquipmentController::class, 'show'])->middleware('permission:equipment,view')->name('show');
        Route::get('/{equipment}/qr.svg', [EquipmentController::class, 'qr'])->middleware('permission:equipment,view')->name('qr');
        Route::put('/{equipment}', [EquipmentController::class, 'update'])->middleware('permission:equipment,edit')->name('update');
        Route::patch('/{equipment}/archive', [EquipmentController::class, 'archive'])->middleware('permission:equipment,delete')->name('archive');
        Route::patch('/{equipment}/restore', [EquipmentController::class, 'restore'])->middleware('permission:equipment,edit')->name('restore');
    });

    // Issue reports
    Route::prefix('issues')->name('issues.')->group(function () {
        Route::get('/', [IssueReportController::class, 'index'])->middleware('permission:issues,view')->name('index');
        Route::post('/', [IssueReportController::class, 'store'])->middleware('permission:issues,create')->name('store');
        Route::get('/{issue}', [IssueReportController::class, 'show'])->middleware('permission:issues,view')->name('show');
        Route::get('/{issue}/photo', [IssueReportController::class, 'photo'])->middleware('permission:issues,view')->name('photo');
        Route::post('/{issue}/comments', [IssueReportController::class, 'comment'])->middleware(['permission:issues,view', 'throttle:20,1'])->name('comments.store');
        Route::put('/{issue}', [IssueReportController::class, 'update'])->middleware('permission:issues,edit')->name('update');
        Route::patch('/{issue}/status', [IssueReportController::class, 'updateStatus'])->middleware('permission:issues,edit')->name('status');
        Route::delete('/{issue}', [IssueReportController::class, 'destroy'])->middleware('permission:issues,delete')->name('destroy');
    });

    // Maintenance tasks
    Route::prefix('maintenance')->name('maintenance.')->group(function () {
        Route::get('/', [MaintenanceTaskController::class, 'index'])->middleware('permission:maintenance,view')->name('index');
        Route::post('/', [MaintenanceTaskController::class, 'store'])->middleware('permission:maintenance,create')->name('store');
        Route::put('/{task}', [MaintenanceTaskController::class, 'update'])->middleware('permission:maintenance,edit')->name('update');
        Route::patch('/{task}/complete', [MaintenanceTaskController::class, 'complete'])->middleware('permission:maintenance,edit')->name('complete');
        Route::delete('/{task}', [MaintenanceTaskController::class, 'destroy'])->middleware('permission:maintenance,delete')->name('destroy');
    });

    // Preventive maintenance schedule (+ completion log: ?view=log)
    Route::prefix('preventive')->name('preventive.')->group(function () {
        Route::get('/', [PreventiveScheduleController::class, 'index'])->middleware('permission:preventive,view')->name('index');
        Route::post('/', [PreventiveScheduleController::class, 'store'])->middleware('permission:preventive,create')->name('store');
        Route::put('/{schedule}', [PreventiveScheduleController::class, 'update'])->middleware('permission:preventive,edit')->name('update');
        Route::patch('/{schedule}/done', [PreventiveScheduleController::class, 'markDone'])->middleware('permission:preventive,edit')->name('done');
        Route::delete('/{schedule}', [PreventiveScheduleController::class, 'destroy'])->middleware('permission:preventive,delete')->name('destroy');
    });

    // Laboratory booking, teacher requests, closures
    Route::prefix('bookings')->name('bookings.')->group(function () {
        Route::get('/', [LabBookingController::class, 'index'])->middleware('permission:bookings,view')->name('index');
        Route::get('/create', [LabBookingController::class, 'create'])->middleware('permission:bookings,create')->name('create');
        Route::post('/', [LabBookingController::class, 'store'])->middleware('permission:bookings,create')->name('store');
        Route::put('/capacity', [LabBookingController::class, 'updateCapacity'])->middleware('permission:bookings,edit')->name('capacity');

        Route::get('/request', [LabBookingController::class, 'requestForm'])->middleware('permission:bookings,view')->name('request');
        Route::post('/request', [LabBookingController::class, 'storeRequest'])->middleware(['permission:bookings,view', 'throttle:20,1'])->name('request.store');

        Route::post('/closures', [LabBookingController::class, 'storeClosure'])->middleware('permission:bookings,edit')->name('closures.store');
        Route::delete('/closures/{closure}', [LabBookingController::class, 'destroyClosure'])->middleware('permission:bookings,edit')->name('closures.destroy');

        Route::get('/{booking}', [LabBookingController::class, 'show'])->middleware('permission:bookings,view')->name('show');
        Route::get('/{booking}/edit', [LabBookingController::class, 'edit'])->middleware('permission:bookings,edit')->name('edit');
        Route::put('/{booking}', [LabBookingController::class, 'update'])->middleware('permission:bookings,edit')->name('update');
        Route::patch('/{booking}/time-in', [LabBookingController::class, 'timeIn'])->middleware('permission:bookings,edit')->name('time-in');
        Route::patch('/{booking}/time-out', [LabBookingController::class, 'timeOut'])->middleware('permission:bookings,edit')->name('time-out');
        Route::patch('/{booking}/cancel', [LabBookingController::class, 'cancel'])->middleware('permission:bookings,edit')->name('cancel');
        Route::patch('/{booking}/no-show', [LabBookingController::class, 'noShow'])->middleware('permission:bookings,edit')->name('no-show');
        Route::patch('/{booking}/approve', [LabBookingController::class, 'approve'])->middleware('permission:bookings,edit')->name('approve');
        Route::patch('/{booking}/decline', [LabBookingController::class, 'decline'])->middleware('permission:bookings,edit')->name('decline');
        Route::patch('/{booking}/withdraw', [LabBookingController::class, 'withdraw'])->middleware('permission:bookings,view')->name('withdraw');
        Route::delete('/{booking}', [LabBookingController::class, 'destroy'])->middleware('permission:bookings,delete')->name('destroy');
    });

    // Class lists (saved student names per section)
    // Class lists: booking staff manage all; teachers see all and manage the ones they made (checked in the controller).
    Route::prefix('class-lists')->name('sections.')->group(function () {
        Route::get('/', [SectionController::class, 'index'])->name('index');
        Route::get('/create', [SectionController::class, 'create'])->name('create');
        Route::post('/', [SectionController::class, 'store'])->name('store');
        Route::get('/{section}/edit', [SectionController::class, 'edit'])->name('edit');
        Route::put('/{section}', [SectionController::class, 'update'])->name('update');
        Route::delete('/{section}', [SectionController::class, 'destroy'])->name('destroy');
        Route::get('/{section}', [SectionController::class, 'show'])->name('show');
    });

    // Access control (Administrator only)
    Route::prefix('access-control')->name('access.')->middleware('role:admin')->group(function () {
        Route::get('/', [AccessControlController::class, 'index'])->name('index');
        Route::post('/users', [AccessControlController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [AccessControlController::class, 'updateUser'])->name('users.update');
        Route::patch('/users/{user}/toggle', [AccessControlController::class, 'toggleUser'])->name('users.toggle');
        Route::put('/permissions', [AccessControlController::class, 'updatePermissions'])->name('permissions.update');
        Route::post('/permissions/reset', [AccessControlController::class, 'resetPermissions'])->name('permissions.reset');
    });

    // Administration: activity log, recycle bin, laboratories and backup
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/activity', ActivityLogController::class)->name('activity');
        Route::get('/recycle-bin', [RecycleBinController::class, 'index'])->name('trash');
        Route::patch('/recycle-bin/{type}/{id}', [RecycleBinController::class, 'restore'])->whereNumber('id')->name('trash.restore');
        Route::delete('/recycle-bin/{type}/{id}', [RecycleBinController::class, 'destroy'])->whereNumber('id')->name('trash.destroy');
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::post('/labs', [SettingsController::class, 'storeLab'])->name('labs.store');
        Route::put('/labs/{lab}', [SettingsController::class, 'updateLab'])->name('labs.update');
        Route::get('/backup', [SettingsController::class, 'backup'])->middleware('throttle:5,1')->name('backup');
    });
});
