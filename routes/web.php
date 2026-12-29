<?php

use App\Http\Controllers\Admin\LibraryController;
use App\Http\Controllers\Admin\PrescriptionTemplateController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\VisitController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'home'])->name('home');
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');
    Route::post('ping', fn () => response()->json(['ok' => true]))->name('ping');
    Route::get('password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('password', [AuthController::class, 'updatePassword'])->name('password.update');

    Route::get('reception', [DashboardController::class, 'reception'])->middleware('can:reception.dashboard')->name('reception.dashboard');
    Route::get('doctor', [DashboardController::class, 'doctor'])->middleware('can:doctor.dashboard')->name('doctor.dashboard');

    Route::middleware('can:patients.manage')->group(function () {
        Route::get('patients/create', [PatientController::class, 'create'])->name('patients.create');
        Route::get('patients/duplicates', [PatientController::class, 'duplicates'])->name('patients.duplicates');
        Route::post('patients', [PatientController::class, 'store'])->name('patients.store');
        Route::get('patients/{patient}/edit', [PatientController::class, 'edit'])->name('patients.edit');
        Route::put('patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
        Route::post('patients/{patient}/consents', [PatientController::class, 'storeConsent'])->name('patients.consents');
    });
    Route::middleware('can:patients.view')->group(function () {
        Route::get('patients', [PatientController::class, 'index'])->name('patients.index');
        Route::get('patients/search', [PatientController::class, 'search'])->name('patients.search');
        Route::get('patients/{patient}', [PatientController::class, 'show'])->name('patients.show');
        Route::get('patients/{patient}/timeline', [PatientController::class, 'timeline'])->name('patients.timeline');
    });
    Route::post('patients/{patient}/archive', [PatientController::class, 'archive'])->middleware('can:patients.archive')->name('patients.archive');
    Route::delete('patients/{patient}', [PatientController::class, 'destroy'])->middleware('can:patients.delete')->name('patients.destroy');
    Route::get('patients/{patient}/export', [PatientController::class, 'export'])->middleware('can:clinical.view')->name('patients.export');

    Route::middleware('can:vitals.manage')->group(function () {
        Route::post('patients/{patient}/history', [PatientController::class, 'storeHistory'])->name('patients.history');
        Route::post('patients/{patient}/vitals', [PatientController::class, 'storeVitals'])->name('patients.vitals');
    });

    Route::middleware('can:appointments.manage')->group(function () {
        Route::get('visits/new', [VisitController::class, 'create'])->name('visits.create');
        Route::get('patients/{patient}/summary', [VisitController::class, 'summary'])->name('patients.summary');
        Route::post('patients/{patient}/visits/begin', [VisitController::class, 'begin'])->name('visits.begin');
        Route::post('patients/{patient}/visits', [VisitController::class, 'store'])->name('visits.store');
        Route::post('visits/{visit}/cancel', [VisitController::class, 'cancel'])->name('visits.cancel');
        Route::get('appointments/slots', [AppointmentController::class, 'slots'])->name('appointments.slots');
        Route::post('appointments/{appointment}/check-in', [VisitController::class, 'checkInAppointment'])->name('appointments.check-in');
        Route::post('appointments/{appointment}/close', [AppointmentController::class, 'close'])->name('appointments.close');
        Route::resource('appointments', AppointmentController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
    });

    Route::middleware('can:followups.manage')->group(function () {
        Route::get('follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index');
        Route::post('patients/{patient}/follow-ups', [FollowUpController::class, 'store'])->name('follow-ups.store');
        Route::put('follow-ups/{followUp}', [FollowUpController::class, 'update'])->name('follow-ups.update');
        Route::post('follow-ups/{followUp}/contact', [FollowUpController::class, 'contact'])->name('follow-ups.contact');
        Route::post('follow-ups/{followUp}/whatsapp', [FollowUpController::class, 'whatsapp'])->name('follow-ups.whatsapp');
    });

    Route::middleware('can:clinical.manage')->group(function () {
        Route::post('visits/{visit}/start', [VisitController::class, 'start'])->name('visits.start');
        Route::prefix('consultations/{consultation}')->name('consultations.')->controller(ConsultationController::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::put('details', 'details');
            Route::post('diagnoses', 'addDiagnoses');
            Route::post('diagnoses/custom', 'customDiagnosis');
            Route::delete('diagnoses/{diagnosis}', 'removeDiagnosis');
            Route::post('teeth', 'recordTeeth');
            Route::post('treatments', 'addTreatments');
            Route::patch('treatments/{treatment}', 'updateTreatment');
            Route::post('treatments/{treatment}/sessions', 'addSession');
            Route::put('prescription', 'savePrescription');
            Route::post('complete', 'complete');
            Route::post('addenda', 'addAddendum')->name('addenda');
        });
        Route::post('prescriptions/{prescription}/revise', [PrescriptionController::class, 'revise'])->name('prescriptions.revise');
        Route::post('prescriptions/{prescription}/approve', [PrescriptionController::class, 'approve'])->name('prescriptions.approve');
        Route::delete('prescriptions/{prescription}', [PrescriptionController::class, 'discard'])->name('prescriptions.discard');
    });
    Route::get('prescriptions/{prescription}/pdf', [PrescriptionController::class, 'pdf'])->middleware('can:prescriptions.print')->name('prescriptions.pdf');

    Route::middleware('can:billing.manage')->group(function () {
        Route::get('patients/{patient}/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('patients/{patient}/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::post('invoices/{invoice}/payments', [InvoiceController::class, 'pay'])->name('invoices.pay');
    });
    Route::middleware('can:billing.view')->group(function () {
        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
        Route::get('payments/{payment}/receipt', [InvoiceController::class, 'receipt'])->name('payments.receipt');
    });
    Route::middleware('can:billing.void')->group(function () {
        Route::post('payments/{payment}/void', [InvoiceController::class, 'voidPayment'])->name('payments.void');
        Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');
    });

    // Each library checks its own ability, because prices are administrator-only.
    Route::get('libraries/{library}', [LibraryController::class, 'index'])->name('libraries.index');
    Route::post('libraries/{library}', [LibraryController::class, 'store'])->name('libraries.store');
    Route::post('libraries/{library}/quick', [LibraryController::class, 'quick'])->name('libraries.quick')->whereIn('library', ['treatments', 'medicines']);
    Route::delete('libraries/{library}/{id}', [LibraryController::class, 'destroy'])->name('libraries.destroy')->whereNumber('id');
    Route::put('libraries/{library}/{id}', [LibraryController::class, 'update'])->name('libraries.update')->whereNumber('id');
    Route::post('libraries/{library}/{id}/toggle', [LibraryController::class, 'toggle'])->name('libraries.toggle')->whereNumber('id');

    Route::middleware('can:libraries.clinical')->controller(PrescriptionTemplateController::class)->prefix('prescription-templates')->name('templates.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('{template}', 'update')->name('update');
        Route::post('{template}/toggle', 'toggle')->name('toggle');
    });

    Route::middleware('can:reports.view')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    });
    Route::prefix('admin')->group(function () {
        Route::middleware('can:users.manage')->group(function () {
            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::post('users', [UserController::class, 'store'])->name('users.store');
            Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        });
        Route::middleware('can:settings.manage')->group(function () {
            Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
            Route::get('messages', [SystemController::class, 'messages'])->name('messages.index');
        });
        Route::get('audit', [SystemController::class, 'audit'])->middleware('can:audit.view')->name('audit.index');
        Route::middleware('can:backups.manage')->group(function () {
            Route::get('backups', [SystemController::class, 'backups'])->name('backups.index');
            Route::post('backups', [SystemController::class, 'createBackup'])->name('backups.store');
            Route::get('backups/{backup}/download', [SystemController::class, 'downloadBackup'])->name('backups.download');
            Route::post('backups/restore', [SystemController::class, 'restore'])->name('backups.restore');
        });
    });
});
