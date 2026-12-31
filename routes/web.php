<?php

use App\Http\Controllers\BackupController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CompanySettingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstallationJobController;
use App\Http\Controllers\MaintenanceScheduleController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicStorageAssetController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\SalesReturnController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ServiceReportController;
use App\Http\Controllers\ServiceTicketController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TechnicianController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

/*
 * Public - logos need to render on the login page before anyone is
 * authenticated, and this needs to work regardless of whether the
 * public/storage symlink exists (see PublicStorageAssetController).
 */
Route::get('/files/{path}', [PublicStorageAssetController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.file');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

});

Route::middleware(['auth'])->group(function () {
    /**
     * Register standard module resource routes gated by `{module}.{view,create,edit,delete}`.
     *
     * @param  array<int, string>  $only
     * @param  array<int, string>  $except
     */
    $registerModuleResource = function (
        string $uri,
        string $controller,
        string $module,
        array $only = ['index', 'create', 'show', 'edit', 'destroy'],
        array $except = [],
    ): void {
        $actions = array_values(array_diff($only, $except));

        if (in_array('index', $actions, true)) {
            Route::resource($uri, $controller)->only(['index'])->middleware("permission:{$module}.view");
        }

        if (in_array('create', $actions, true)) {
            Route::resource($uri, $controller)->only(['create', 'store'])->middleware("permission:{$module}.create");
        }

        if (in_array('show', $actions, true)) {
            Route::resource($uri, $controller)->only(['show'])->middleware("permission:{$module}.view");
        }

        if (in_array('edit', $actions, true)) {
            Route::resource($uri, $controller)->only(['edit', 'update'])->middleware("permission:{$module}.edit");
        }

        if (in_array('destroy', $actions, true)) {
            Route::resource($uri, $controller)->only(['destroy'])->middleware("permission:{$module}.delete");
        }
    };

    /*
    |--------------------------------------------------------------------------
    | Master Data
    |--------------------------------------------------------------------------
    */

    $registerModuleResource('categories', CategoryController::class, 'categories');

    $registerModuleResource('brands', BrandController::class, 'brands', except: ['show']);

    $registerModuleResource('units', UnitController::class, 'units', except: ['show']);

    $registerModuleResource('suppliers', SupplierController::class, 'suppliers', except: ['show']);

    $registerModuleResource('customers', CustomerController::class, 'customers', except: ['show']);

    $registerModuleResource('products', ProductController::class, 'products');

    Route::get('/products/{product}/barcode', [ProductController::class, 'barcode'])
        ->middleware('permission:products.view')
        ->name('products.barcode');

    /*
    |--------------------------------------------------------------------------
    | Administration (Users, Roles & Settings) - Admin / Settings managers
    |--------------------------------------------------------------------------
    */

    Route::middleware(['permission:users.manage'])->group(function () {

        Route::resource('users', UserController::class);

    });

    Route::middleware(['permission:roles.manage'])->group(function () {

        Route::resource('roles', RoleController::class);

    });

    Route::middleware(['permission:settings.manage'])->group(function () {

        Route::get('/settings/company', [CompanySettingController::class, 'edit'])
            ->name('settings.company.edit');

        Route::put('/settings/company', [CompanySettingController::class, 'update'])
            ->name('settings.company.update');

        Route::get('/settings/backups', [BackupController::class, 'index'])
            ->name('settings.backups.index');

        Route::post('/settings/backups', [BackupController::class, 'store'])
            ->name('settings.backups.store');

        Route::get('/settings/backups/{filename}/download', [BackupController::class, 'download'])
            ->where('filename', '[A-Za-z0-9._-]+')
            ->name('settings.backups.download');

        Route::post('/settings/backups/restore', [BackupController::class, 'restore'])
            ->name('settings.backups.restore');

        Route::delete('/settings/backups/{filename}', [BackupController::class, 'destroy'])
            ->where('filename', '[A-Za-z0-9._-]+')
            ->name('settings.backups.destroy');

    });

    /*
    |--------------------------------------------------------------------------
    | Inventory & Purchases
    |--------------------------------------------------------------------------
    */

    Route::get('/purchases/{purchase}/returns/create', [PurchaseReturnController::class, 'create'])
        ->middleware('permission:purchase-returns.create')
        ->name('purchases.returns.create');

    Route::post('/purchases/{purchase}/returns', [PurchaseReturnController::class, 'store'])
        ->middleware('permission:purchase-returns.create')
        ->name('purchases.returns.store');

    Route::get('/purchase-returns/{purchaseReturn}', [PurchaseReturnController::class, 'show'])
        ->middleware('permission:purchase-returns.view')
        ->name('purchase-returns.show');

    Route::get('/purchase-returns', [PurchaseReturnController::class, 'index'])
        ->middleware('permission:purchase-returns.view')
        ->name('purchase-returns.index');

    Route::patch('/purchase-returns/{purchaseReturn}/cancel', [PurchaseReturnController::class, 'cancel'])
        ->middleware('permission:purchase-returns.edit')
        ->name('purchase-returns.cancel');

    Route::get('/purchase-returns/{purchaseReturn}/print', [PurchaseReturnController::class, 'print'])
        ->middleware('permission:purchase-returns.view')
        ->name('purchase-returns.print');

    Route::get('/purchases/{purchase}/details', [PurchaseReturnController::class, 'purchaseDetails'])
        ->middleware('permission:purchase-returns.create|purchases.view')
        ->name('purchases.details');

    Route::patch('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])
        ->middleware('permission:purchases.edit')
        ->name('purchases.cancel');

    $registerModuleResource('purchases', PurchaseController::class, 'purchases');

    /*
    |--------------------------------------------------------------------------
    | Sales
    |--------------------------------------------------------------------------
    */

    $registerModuleResource('sales', SalesController::class, 'sales');

    Route::get('sales/{sale}/print', [SalesController::class, 'print'])
        ->middleware('permission:sales.view')
        ->name('sales.print');

    Route::post('sales/{sale}/duplicate', [SalesController::class, 'duplicate'])
        ->middleware('permission:sales.create')
        ->name('sales.duplicate');

    Route::patch('sales/{sale}/cancel', [SalesController::class, 'cancel'])
        ->middleware('permission:sales.edit')
        ->name('sales.cancel');

    /*
    |--------------------------------------------------------------------------
    | Sales Returns
    |--------------------------------------------------------------------------
    */

    $registerModuleResource('sales-returns', SalesReturnController::class, 'sales-returns', except: ['edit']);

    Route::get('sales-returns/{salesReturn}/print', [SalesReturnController::class, 'print'])
        ->middleware('permission:sales-returns.view')
        ->name('sales-returns.print');

    Route::patch('sales-returns/{salesReturn}/cancel', [SalesReturnController::class, 'cancel'])
        ->middleware('permission:sales-returns.edit')
        ->name('sales-returns.cancel');

    /*
    |--------------------------------------------------------------------------
    | Stock Adjustments
    |--------------------------------------------------------------------------
    */

    $registerModuleResource('stock-adjustments', StockAdjustmentController::class, 'stock-adjustments', only: ['index', 'create', 'show']);

    /*
    |--------------------------------------------------------------------------
    | Installation & Services
    |--------------------------------------------------------------------------
    */

    $registerModuleResource('services', ServiceController::class, 'services');

    $registerModuleResource('technicians', TechnicianController::class, 'technicians');

    $registerModuleResource('quotations', QuotationController::class, 'quotations');

    Route::patch('quotations/{quotation}/send', [QuotationController::class, 'send'])
        ->middleware('permission:quotations.edit')
        ->name('quotations.send');

    Route::patch('quotations/{quotation}/accept', [QuotationController::class, 'accept'])
        ->middleware('permission:quotations.edit')
        ->name('quotations.accept');

    Route::patch('quotations/{quotation}/reject', [QuotationController::class, 'reject'])
        ->middleware('permission:quotations.edit')
        ->name('quotations.reject');

    Route::get('quotations/{quotation}/print', [QuotationController::class, 'print'])
        ->middleware('permission:quotations.view')
        ->name('quotations.print');

    $registerModuleResource('installation-jobs', InstallationJobController::class, 'installation-jobs');

    Route::patch('installation-jobs/{installationJob}/start', [InstallationJobController::class, 'start'])
        ->middleware('permission:installation-jobs.edit')
        ->name('installation-jobs.start');

    Route::patch('installation-jobs/{installationJob}/complete', [InstallationJobController::class, 'complete'])
        ->middleware('permission:installation-jobs.edit')
        ->name('installation-jobs.complete');

    Route::patch('installation-jobs/{installationJob}/cancel', [InstallationJobController::class, 'cancel'])
        ->middleware('permission:installation-jobs.edit')
        ->name('installation-jobs.cancel');

    $registerModuleResource('service-tickets', ServiceTicketController::class, 'service-tickets');

    Route::patch('service-tickets/{serviceTicket}/start', [ServiceTicketController::class, 'start'])
        ->middleware('permission:service-tickets.edit')
        ->name('service-tickets.start');

    Route::patch('service-tickets/{serviceTicket}/resolve', [ServiceTicketController::class, 'resolve'])
        ->middleware('permission:service-tickets.edit')
        ->name('service-tickets.resolve');

    Route::patch('service-tickets/{serviceTicket}/close', [ServiceTicketController::class, 'close'])
        ->middleware('permission:service-tickets.edit')
        ->name('service-tickets.close');

    Route::patch('service-tickets/{serviceTicket}/reopen', [ServiceTicketController::class, 'reopen'])
        ->middleware('permission:service-tickets.edit')
        ->name('service-tickets.reopen');

    $registerModuleResource('maintenance-schedules', MaintenanceScheduleController::class, 'maintenance-schedules');

    Route::patch('maintenance-schedules/{maintenanceSchedule}/log-visit', [MaintenanceScheduleController::class, 'logVisit'])
        ->middleware('permission:maintenance-schedules.edit')
        ->name('maintenance-schedules.log-visit');

    Route::patch('maintenance-schedules/{maintenanceSchedule}/pause', [MaintenanceScheduleController::class, 'pause'])
        ->middleware('permission:maintenance-schedules.edit')
        ->name('maintenance-schedules.pause');

    Route::patch('maintenance-schedules/{maintenanceSchedule}/resume', [MaintenanceScheduleController::class, 'resume'])
        ->middleware('permission:maintenance-schedules.edit')
        ->name('maintenance-schedules.resume');

    Route::patch('maintenance-schedules/{maintenanceSchedule}/cancel', [MaintenanceScheduleController::class, 'cancel'])
        ->middleware('permission:maintenance-schedules.edit')
        ->name('maintenance-schedules.cancel');

    Route::get('service-reports', [ServiceReportController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('service-reports.index');

    /*
    |--------------------------------------------------------------------------
    | User Profile
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/reports.php';
