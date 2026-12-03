<?php

use App\Http\Controllers\Auth\AcceptTenantInvitationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Owner\InvoiceController as OwnerInvoiceController;
use App\Http\Controllers\Owner\LeaseAgreementController;
use App\Http\Controllers\Owner\MaintenanceTicketController as OwnerMaintenanceTicketController;
use App\Http\Controllers\Owner\PaymentController;
use App\Http\Controllers\Owner\PropertyController;
use App\Http\Controllers\Owner\RoomController;
use App\Http\Controllers\Owner\TenancyController;
use App\Http\Controllers\Owner\TenantInvitationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Tenant\InvoiceController as TenantInvoiceController;
use App\Http\Controllers\Tenant\LeaseAgreementController as TenantLeaseAgreementController;
use App\Http\Controllers\Tenant\MaintenanceTicketController as TenantMaintenanceTicketController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => false,
    ]);
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/invite/{invitation}/{token}', [AcceptTenantInvitationController::class, 'show'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('tenant-invitations.accept');
Route::post('/invite/{invitation}/{token}', [AcceptTenantInvitationController::class, 'store'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('tenant-invitations.store');

// Route Owner
Route::middleware(['auth', 'verified', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/property/edit', [PropertyController::class, 'edit'])->name('property.edit');
    Route::patch('/property/{property}', [PropertyController::class, 'update'])->name('property.update');
    Route::resource('rooms', RoomController::class)->except(['destroy']);
    Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');
    Route::resource('tenancies', TenancyController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
    Route::resource('invoices', OwnerInvoiceController::class)->except(['destroy']);
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/maintenance-tickets', [OwnerMaintenanceTicketController::class, 'index'])->name('maintenance-tickets.index');
    Route::get('/maintenance-tickets/{maintenanceTicket}', [OwnerMaintenanceTicketController::class, 'show'])->name('maintenance-tickets.show');
    Route::patch('/maintenance-tickets/{maintenanceTicket}', [OwnerMaintenanceTicketController::class, 'update'])->name('maintenance-tickets.update');
    Route::get('/maintenance-tickets/{maintenanceTicket}/photo', [OwnerMaintenanceTicketController::class, 'photo'])->name('maintenance-tickets.photo');
    Route::resource('lease-agreements', LeaseAgreementController::class)->except(['destroy']);
    Route::get('/lease-agreements/{leaseAgreement}/file', [LeaseAgreementController::class, 'download'])->name('lease-agreements.file');
    Route::get('/tenant-invitations', [TenantInvitationController::class, 'index'])->name('tenant-invitations.index');
    Route::get('/tenant-invitations/create', [TenantInvitationController::class, 'create'])->name('tenant-invitations.create');
    Route::post('/tenant-invitations', [TenantInvitationController::class, 'store'])->middleware('throttle:10,1')->name('tenant-invitations.store');
});

Route::middleware(['auth', 'verified', 'role:tenant'])->prefix('tenant')->name('tenant.')->group(function () {
    Route::get('/invoices', [TenantInvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [TenantInvoiceController::class, 'show'])->name('invoices.show');
    Route::resource('maintenance-tickets', TenantMaintenanceTicketController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/maintenance-tickets/{maintenanceTicket}/photo', [TenantMaintenanceTicketController::class, 'photo'])->name('maintenance-tickets.photo');
    Route::resource('lease-agreements', TenantLeaseAgreementController::class)->only(['index', 'show']);
    Route::get('/lease-agreements/{leaseAgreement}/file', [TenantLeaseAgreementController::class, 'download'])->name('lease-agreements.file');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
