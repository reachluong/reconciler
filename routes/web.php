<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MerchantController;
use App\Http\Controllers\ReconciliationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ReconciliationController::class, 'index'])->name('dashboard');
Route::post('/import', [ReconciliationController::class, 'import'])->name('reconcile.import');
Route::patch('/pnc/{bankData}', [ReconciliationController::class, 'updatePnc'])->name('pnc.update');
Route::post('/pnc/auto-categorize', [ReconciliationController::class, 'autoCategorize'])->name('pnc.auto-categorize');
Route::post('/pnc/approve-clean', [ReconciliationController::class, 'approveAllClean'])->name('pnc.approve-clean');
Route::post('/export/quickbooks', [ReconciliationController::class, 'exportQuickBooks'])->name('export.qb');
Route::post('/workspace/clear', [ReconciliationController::class, 'clearWorkspace'])->name('workspace.clear');

Route::get('/merchants/lookup', [MerchantController::class, 'lookup'])->name('merchants.lookup');
Route::resource('merchants', MerchantController::class)->only(['index', 'store', 'update', 'destroy']);
Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);