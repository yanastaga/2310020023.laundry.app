<?php

use App\Http\Controllers\BranchController;
use App\Http\Controllers\BranchPriceController;
use App\Http\Controllers\CashSessionController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceCategoryController;
use App\Http\Controllers\ServiceController;
use App\Models\Branch;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'verified', 'branch.active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/sales/export', [ReportController::class, 'exportSales'])->name('reports.sales.export');
    Route::get('/reports/by-service', [ReportController::class, 'byService'])->name('reports.by-service');
    Route::get('/reports/by-payment-method', [ReportController::class, 'byPaymentMethod'])->name('reports.by-payment-method');
    Route::get('/reports/by-branch', [ReportController::class, 'byBranch'])->name('reports.by-branch');
    Route::get('/reports/receivables', [ReportController::class, 'receivables'])->name('reports.receivables');
    Route::post('/branch/switch', [BranchController::class, 'switch'])->name('branch.switch');

    Route::get('/branches/{branch:code}/orders/{order}', fn (Branch $branch): never => abort(404))
        ->middleware('branch.access')
        ->name('branches.orders.show');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
    Route::get('/orders/{order}/print', [OrderController::class, 'print'])->whereNumber('order')->name('orders.print');
    Route::get('/orders/{order}/payments/create', [PaymentController::class, 'create'])->whereNumber('order')->name('payments.create');
    Route::post('/orders/{order}/payments', [PaymentController::class, 'store'])->whereNumber('order')->name('payments.store');

    Route::get('/cash-sessions', [CashSessionController::class, 'index'])->name('cash-sessions.index');
    Route::post('/cash-sessions', [CashSessionController::class, 'store'])->name('cash-sessions.store');
    Route::get('/cash-sessions/{session}/close', [CashSessionController::class, 'closeForm'])
        ->whereNumber('session')->name('cash-sessions.close-form');
    Route::post('/cash-sessions/{session}/close', [CashSessionController::class, 'close'])
        ->whereNumber('session')->name('cash-sessions.close');

    Route::get('/production', [ProductionController::class, 'index'])->name('production.index');
    Route::get('/production/orders/{order}', [ProductionController::class, 'show'])->whereNumber('order')->name('production.show');
    Route::post('/production/orders/{order}/items/{item}/advance', [ProductionController::class, 'advance'])
        ->whereNumber(['order', 'item'])->name('production.advance');
    Route::post('/production/orders/{order}/items/{item}/regress', [ProductionController::class, 'regress'])
        ->whereNumber(['order', 'item'])->name('production.regress');
    Route::post('/production/orders/{order}/handover', [ProductionController::class, 'handover'])
        ->whereNumber('order')->name('production.handover');

    Route::resource('customers', CustomerController::class)->except('show');

    Route::middleware('can:manage-master-data')->group(function () {
        Route::resource('service-categories', ServiceCategoryController::class)->except('show');
        Route::resource('services', ServiceController::class)->except('show');
        Route::resource('branch-prices', BranchPriceController::class)->except('show');
        Route::resource('payment-methods', PaymentMethodController::class)->except('show');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
