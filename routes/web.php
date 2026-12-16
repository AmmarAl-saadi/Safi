<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TreasuryController;
use Illuminate\Support\Facades\Route;

// Language Switcher
Route::get('locale/{locale}', LocaleController::class)->name('locale.switch');

// Redirect root to dashboard or login
Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Parties
    Route::resource('parties', PartyController::class);

    // Employees & Payroll
    Route::post('employees/{employee}/transactions', [EmployeeController::class, 'storeTransaction'])->name('employees.transaction.store');
    Route::delete('employees/transactions/{transaction}', [EmployeeController::class, 'destroyTransaction'])->name('employees.transaction.destroy');
    Route::resource('employees', EmployeeController::class);

    // Purchases
    Route::post('purchases/bulk-store', [PurchaseController::class, 'bulkStore'])->name('purchases.bulk_store');
    Route::patch('purchases/{purchase}/done', [PurchaseController::class, 'markAsDone'])->name('purchases.done');
    Route::delete('purchases/{purchase}/invoice', [PurchaseController::class, 'destroyInvoice'])->name('purchases.destroy_invoice');
    Route::resource('purchases', PurchaseController::class);

    // Sales
    Route::post('sales/bulk-store', [SaleController::class, 'bulkStore'])->name('sales.bulk_store');
    Route::patch('sales/{sale}/done', [SaleController::class, 'markAsDone'])->name('sales.done');
    Route::resource('sales', SaleController::class);

    // Expenses & Income
    Route::resource('expenses', ExpenseController::class)->except(['show']);
    Route::resource('incomes', IncomeController::class)->except(['show']);

    // Treasury (الصندوق والخزينة)
    Route::get('treasury', [TreasuryController::class, 'index'])->name('treasury.index');
    Route::get('treasury/create', [TreasuryController::class, 'create'])->name('treasury.create');
    Route::post('treasury', [TreasuryController::class, 'store'])->name('treasury.store');
    Route::patch('treasury/{transaction}/complete', [TreasuryController::class, 'markAsCompleted'])->name('treasury.complete');
    Route::delete('treasury/{transaction}', [TreasuryController::class, 'destroy'])->name('treasury.destroy');

    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/daily', [ReportController::class, 'daily'])->name('daily');
        Route::get('/monthly', [ReportController::class, 'monthly'])->name('monthly');
        Route::get('/yearly', [ReportController::class, 'yearly'])->name('yearly');
        Route::get('/export/pdf', [ReportController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/export/csv', [ReportController::class, 'exportCsv'])->name('export.csv');
    });

    // Profile & Account Settings
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // System Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Audit Treasury Tool directly in Laravel routes
    Route::get('/audit-treasury', function () {
        require public_path('audit_treasury.php');
    })->name('audit.treasury');
});

require __DIR__.'/auth.php';
