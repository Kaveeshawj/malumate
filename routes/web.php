<?php

use App\Modules\Auth\Controllers\LoginController;
use App\Modules\Boats\Controllers\BoatController;
use App\Modules\Crew\Controllers\DocumentController;
use App\Modules\Crew\Controllers\WorkerController;
use App\Modules\Crew\Models\WorkerDocument;
use App\Modules\Dashboard\Controllers\OwnerDashboardController;
use App\Modules\Finance\Controllers\CatchLineController;
use App\Modules\Finance\Controllers\ExpenseBillController;
use App\Modules\Finance\Controllers\ExpenseController;
use App\Modules\Settlements\Controllers\AdvanceController;
use App\Modules\Settlements\Controllers\SettlementController;
use App\Modules\Trips\Controllers\TripController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route(auth()->user()->isOwner() ? 'owner.dashboard' : 'worker.dashboard')
    : view('auth.login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'owner'])->prefix('owner')->group(function () {
    Route::get('/dashboard', OwnerDashboardController::class)->name('owner.dashboard');

    Route::resource('boats', BoatController::class)->names('owner.boats');
    Route::resource('crew', WorkerController::class)
        ->except(['destroy'])
        ->names('owner.crew')
        ->parameters(['crew' => 'worker']);
    Route::post('crew/{worker}/reset-login', [WorkerController::class, 'resetLogin'])->name('owner.crew.reset-login');

    Route::resource('trips', TripController::class)->names('owner.trips');
    Route::patch('trips/{trip}/status', [TripController::class, 'updateStatus'])->name('owner.trips.status');
    Route::put('trips/{trip}/crew', [TripController::class, 'updateCrew'])->name('owner.trips.crew');
    Route::post('trips/{trip}/catch-lines', [CatchLineController::class, 'store'])->name('owner.trips.catch-lines.store');
    Route::post('trips/{trip}/advances', [AdvanceController::class, 'store'])->name('owner.trips.advances.store');
    Route::get('trips/{trip}/settlement', [SettlementController::class, 'preview'])->name('owner.settlements.preview');
    Route::post('trips/{trip}/settlement/finalize', [SettlementController::class, 'finalize'])->name('owner.settlements.finalize');
    Route::post('expenses', [ExpenseController::class, 'store'])->name('owner.expenses.store');
});

Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
    ->middleware(['auth', 'owner'])
    ->name('documents.download');

Route::get('/expense-bills/{bill}/download', [ExpenseBillController::class, 'download'])
    ->middleware(['auth', 'owner'])
    ->name('expense-bills.download');

Route::middleware(['auth', 'worker'])->prefix('worker')->group(function () {
    Route::get('/dashboard', fn () => view('dashboard.worker'))->name('worker.dashboard');
    Route::get('/my-documents', function () {
        $workerId = auth()->user()->worker_id;
        $documents = WorkerDocument::query()
            ->with('file')
            ->where('worker_id', $workerId)
            ->whereNotIn('doc_type', ['NIC_FRONT', 'NIC_BACK'])
            ->get();

        return view('dashboard.my-documents', compact('documents'));
    })->name('worker.my-documents');
});
