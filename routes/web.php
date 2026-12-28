<?php

use App\Http\Controllers\Catalog\LabTestComponentController;
use App\Http\Controllers\Catalog\LabTestController;
use App\Http\Controllers\Catalog\TestCategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Orders\OrderReportController;
use App\Http\Controllers\Patients\PatientController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::inertia('plan', 'plan')
        ->middleware('permission:plan.view')
        ->name('plan');

    Route::get('patients', [PatientController::class, 'index'])
        ->middleware('permission:patients.view')
        ->name('patients.index');

    Route::get('patients/create', [PatientController::class, 'create'])
        ->middleware('permission:patients.create')
        ->name('patients.create');

    Route::post('patients', [PatientController::class, 'store'])
        ->middleware('permission:patients.create')
        ->name('patients.store');

    Route::get('patients/{patient}', [PatientController::class, 'show'])
        ->middleware('permission:patients.view')
        ->name('patients.show');

    Route::get('patients/{patient}/edit', [PatientController::class, 'edit'])
        ->middleware('permission:patients.update')
        ->name('patients.edit');

    Route::put('patients/{patient}', [PatientController::class, 'update'])
        ->middleware('permission:patients.update')
        ->name('patients.update');

    Route::inertia('orders', 'placeholder', [
        'title' => 'Orders',
        'description' => 'Laboratory orders are coming in a later release.',
    ])->middleware('permission:orders.view')->name('orders.index');

    Route::inertia('orders/create', 'placeholder', [
        'title' => 'New order',
        'description' => 'Laboratory order creation is coming in a later release.',
    ])->middleware('permission:orders.create')->name('orders.create');

    Route::get('orders/{order}/report', [OrderReportController::class, 'show'])
        ->middleware('permission:reports.view')
        ->name('orders.report');

    Route::inertia('samples', 'placeholder', [
        'title' => 'Samples',
        'description' => 'The sample collection worklist is coming in a later release.',
    ])->middleware('permission:samples.collect')->name('samples.index');

    Route::inertia('lab/worklist', 'placeholder', [
        'title' => 'Lab Worklist',
        'description' => 'Result entry is coming in a later release.',
    ])->middleware('permission:results.enter')->name('lab.worklist');

    Route::resource('catalog/categories', TestCategoryController::class)
        ->except(['show'])
        ->parameters(['categories' => 'category'])
        ->names('catalog.categories')
        ->middleware('permission:catalog.manage');

    Route::resource('catalog/tests', LabTestController::class)
        ->except(['show', 'destroy'])
        ->parameters(['tests' => 'test'])
        ->names('catalog.tests')
        ->middleware('permission:catalog.manage');

    Route::patch('catalog/tests/{test}/deactivate', [LabTestController::class, 'deactivate'])
        ->name('catalog.tests.deactivate')
        ->middleware('permission:catalog.manage');

    Route::patch('catalog/tests/{test}/activate', [LabTestController::class, 'activate'])
        ->name('catalog.tests.activate')
        ->middleware('permission:catalog.manage');

    Route::post('catalog/tests/starter-catalog', [LabTestController::class, 'applyStarterCatalog'])
        ->name('catalog.tests.starter-catalog')
        ->middleware('permission:lab.settings.manage');

    Route::resource('catalog/tests/{test}/components', LabTestComponentController::class)
        ->except(['show'])
        ->parameters(['components' => 'component'])
        ->names('catalog.tests.components')
        ->middleware('permission:catalog.manage')
        ->scoped();

    Route::inertia('reviews', 'placeholder', [
        'title' => 'Reviews',
        'description' => 'The review queue is coming in a later release.',
    ])->middleware('permission:results.approve')->name('reviews.index');

    Route::inertia('team', 'placeholder', [
        'title' => 'Team',
        'description' => 'Team management is coming in a later release.',
    ])->middleware('permission:users.manage')->name('team.index');
});

require __DIR__.'/settings.php';
