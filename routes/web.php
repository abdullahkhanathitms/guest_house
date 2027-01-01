<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CashManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PoliceReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Guest / Authentication Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetToken'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Authenticated Application Routes
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');
    Route::get('/dashboard/sales-overview', [DashboardController::class, 'salesOverview'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard.sales-overview');

    // Hotels / Properties Module
    Route::prefix('hotels')->name('hotels.')->group(function (): void {
        Route::get('/', [HotelController::class, 'index'])->middleware('permission:hotels.view')->name('index');
        Route::get('/create', [HotelController::class, 'create'])->middleware('permission:hotels.manage')->name('create');
        Route::post('/', [HotelController::class, 'store'])->middleware('permission:hotels.manage')->name('store');
        Route::get('/{hotel}', [HotelController::class, 'show'])->middleware('permission:hotels.view')->name('show');
        Route::get('/{hotel}/edit', [HotelController::class, 'edit'])->middleware('permission:hotels.manage')->name('edit');
        Route::put('/{hotel}', [HotelController::class, 'update'])->middleware('permission:hotels.manage')->name('update');
        Route::delete('/{hotel}', [HotelController::class, 'destroy'])->middleware('permission:hotels.manage')->name('destroy');
    });

    // Financial Ledger Module
    Route::prefix('ledger')->name('ledger.')->group(function (): void {
        Route::get('/', [LedgerController::class, 'index'])->middleware('permission:ledger.view')->name('index');
        Route::get('/print', [LedgerController::class, 'print'])->middleware('permission:ledger.view|ledger.export')->name('print');
        Route::get('/pdf', [LedgerController::class, 'pdf'])->middleware('permission:ledger.view|ledger.export')->name('pdf');
        Route::get('/excel', [LedgerController::class, 'excel'])->middleware('permission:ledger.view|ledger.export')->name('excel');
        Route::post('/accounts', [LedgerController::class, 'storeAccount'])->middleware('permission:ledger.manage')->name('accounts.store');
        Route::put('/accounts/{account}', [LedgerController::class, 'updateAccount'])->middleware('permission:ledger.manage')->name('accounts.update');
        Route::post('/entries', [LedgerController::class, 'storeEntry'])->middleware('permission:ledger.manage')->name('entries.store');
        Route::put('/entries/{entry}', [LedgerController::class, 'updateEntry'])->middleware('permission:ledger.manage')->name('entries.update');
        Route::post('/entries/{entry}/move', [LedgerController::class, 'moveEntry'])->middleware('permission:ledger.manage')->name('entries.move');
        Route::delete('/entries/{entry}', [LedgerController::class, 'destroyEntry'])->middleware('permission:ledger.manage')->name('entries.destroy');
    });

    // Bookings Module
    Route::prefix('bookings')->name('bookings.')->group(function (): void {
        Route::get('/', [BookingController::class, 'index'])->middleware('permission:bookings.view')->name('index');
        Route::get('/available-rooms', [BookingController::class, 'availableRooms'])->middleware('permission:bookings.create')->name('available-rooms');
        Route::get('/create', [BookingController::class, 'create'])->middleware('permission:bookings.create')->name('create');
        Route::post('/', [BookingController::class, 'store'])->middleware('permission:bookings.create')->name('store');
        Route::get('/{booking}', [BookingController::class, 'show'])->middleware('permission:bookings.view')->name('show');
        Route::get('/{booking}/edit', [BookingController::class, 'edit'])->middleware('permission:bookings.edit')->name('edit');
        Route::put('/{booking}', [BookingController::class, 'update'])->middleware('permission:bookings.edit')->name('update');
        Route::post('/{booking}/check-in', [BookingController::class, 'checkIn'])->middleware('permission:bookings.checkin_checkout')->name('check-in');
        Route::post('/{booking}/check-out', [BookingController::class, 'checkOut'])->middleware('permission:bookings.checkin_checkout')->name('check-out');
        Route::post('/{booking}/extend', [BookingController::class, 'extendStay'])->middleware('permission:bookings.edit')->name('extend');
        Route::post('/{booking}/change-room', [BookingController::class, 'changeRoom'])->middleware('permission:bookings.edit')->name('change-room');
        Route::post('/{booking}/services', [BookingController::class, 'addService'])->middleware('permission:bookings.edit')->name('services.store');
        Route::post('/{booking}/charges', [BookingController::class, 'addCharge'])->middleware('permission:bookings.edit')->name('charges.store');
        Route::post('/{booking}/guests', [BookingController::class, 'addGuest'])->middleware('permission:bookings.edit')->name('guests.store');
        Route::post('/{booking}/cancel', [BookingController::class, 'cancel'])->middleware('permission:bookings.cancel')->name('cancel');
    });

    // Rooms Module
    Route::prefix('rooms')->name('rooms.')->group(function (): void {
        Route::get('/', [RoomController::class, 'index'])->middleware('permission:rooms.view')->name('index');
        Route::get('/calendar', [RoomController::class, 'calendar'])->middleware('permission:rooms.view')->name('calendar');
        Route::get('/create', [RoomController::class, 'create'])->middleware('permission:rooms.manage')->name('create');
        Route::post('/', [RoomController::class, 'store'])->middleware('permission:rooms.manage')->name('store');
        Route::post('/types', [RoomController::class, 'storeRoomType'])->middleware('permission:rooms.manage')->name('types.store');
        Route::get('/{room}', [RoomController::class, 'show'])->middleware('permission:rooms.view')->name('show');
        Route::get('/{room}/edit', [RoomController::class, 'edit'])->middleware('permission:rooms.manage')->name('edit');
        Route::put('/{room}', [RoomController::class, 'update'])->middleware('permission:rooms.manage')->name('update');
        Route::delete('/{room}', [RoomController::class, 'destroy'])->middleware('permission:rooms.manage')->name('destroy');
        Route::delete('/{room}/images/{image}', [RoomController::class, 'destroyImage'])->middleware('permission:rooms.manage')->name('images.destroy');
        Route::patch('/{room}/status', [RoomController::class, 'updateStatus'])->middleware('permission:rooms.view')->name('status.update');
        Route::post('/{room}/maintenance', [RoomController::class, 'storeMaintenance'])->middleware('permission:rooms.manage')->name('maintenance.store');
        Route::patch('/{room}/maintenance/{maintenance}/resolve', [RoomController::class, 'resolveMaintenance'])->middleware('permission:rooms.manage')->name('maintenance.resolve');
        Route::post('/{room}/pricing', [RoomController::class, 'storeSeasonalPricing'])->middleware('permission:rooms.manage')->name('pricing.store');
    });

    // Guests Module
    Route::prefix('guests')->name('guests.')->group(function (): void {
        Route::get('/', [GuestController::class, 'index'])->middleware('permission:guests.view')->name('index');
        Route::get('/create', [GuestController::class, 'create'])->middleware('permission:guests.manage')->name('create');
        Route::post('/', [GuestController::class, 'store'])->middleware('permission:guests.manage')->name('store');
        Route::get('/{guest}', [GuestController::class, 'show'])->middleware('permission:guests.view')->name('show');
        Route::get('/{guest}/edit', [GuestController::class, 'edit'])->middleware('permission:guests.manage')->name('edit');
        Route::put('/{guest}', [GuestController::class, 'update'])->middleware('permission:guests.manage')->name('update');
        Route::delete('/{guest}', [GuestController::class, 'destroy'])->middleware('permission:guests.manage')->name('destroy');
        Route::post('/{guest}/documents', [GuestController::class, 'uploadDocument'])->middleware('permission:guests.manage')->name('documents.store');
        Route::get('/{guest}/documents/{type}', [GuestController::class, 'viewDocument'])->middleware('permission:guests.documents.view')->name('documents.view');
    });

    // Invoices Module
    Route::prefix('invoices')->name('invoices.')->group(function (): void {
        Route::get('/', [InvoiceController::class, 'index'])->middleware('permission:invoices.view')->name('index');
        Route::post('/generate/{booking}', [InvoiceController::class, 'generateFromBooking'])->middleware('permission:invoices.manage')->name('generate');
        Route::get('/{invoice}', [InvoiceController::class, 'show'])->middleware('permission:invoices.view')->name('show');
        Route::get('/{invoice}/print', [InvoiceController::class, 'print'])->middleware('permission:invoices.view')->name('print');
        Route::get('/{invoice}/pdf', [InvoiceController::class, 'pdf'])->middleware('permission:invoices.view')->name('pdf');
    });

    // Payments Module
    Route::prefix('payments')->name('payments.')->group(function (): void {
        Route::get('/', [PaymentController::class, 'index'])->middleware('permission:payments.view')->name('index');
        Route::post('/', [PaymentController::class, 'store'])->middleware('permission:payments.manage')->name('store');
        Route::post('/refund', [PaymentController::class, 'refund'])->middleware('permission:payments.refund')->name('refund');
        Route::get('/receipt/{receipt}', [PaymentController::class, 'receipt'])->middleware('permission:payments.view')->name('receipt');
        Route::get('/receipt/{receipt}/pdf', [PaymentController::class, 'receiptPdf'])->middleware('permission:payments.view')->name('receipt.pdf');
    });

    // Cash Management Module
    Route::prefix('cash-management')->name('cash.')->group(function (): void {
        Route::get('/', [CashManagementController::class, 'index'])->middleware('permission:cash.view')->name('index');
        Route::post('/open', [CashManagementController::class, 'open'])->middleware('permission:cash.manage')->name('open');
        Route::post('/{cashSession}/close', [CashManagementController::class, 'close'])->middleware('permission:cash.manage')->name('close');
        Route::post('/{cashSession}/transactions', [CashManagementController::class, 'storeTransaction'])->middleware('permission:cash.manage')->name('transactions.store');
        Route::get('/{cashSession}', [CashManagementController::class, 'show'])->middleware('permission:cash.view')->name('show');
    });

    // Expenses Module
    Route::prefix('expenses')->name('expenses.')->group(function (): void {
        Route::get('/', [ExpenseController::class, 'index'])->middleware('permission:expenses.view')->name('index');
        Route::post('/', [ExpenseController::class, 'store'])->middleware('permission:expenses.manage')->name('store');
        Route::post('/categories', [ExpenseController::class, 'storeCategory'])->middleware('permission:expenses.manage')->name('categories.store');
        Route::post('/suppliers', [ExpenseController::class, 'storeSupplier'])->middleware('permission:expenses.manage')->name('suppliers.store');
        Route::get('/{expense}', [ExpenseController::class, 'show'])->middleware('permission:expenses.view')->name('show');
        Route::put('/{expense}', [ExpenseController::class, 'update'])->middleware('permission:expenses.manage')->name('update');
        Route::delete('/{expense}', [ExpenseController::class, 'destroy'])->middleware('permission:expenses.delete')->name('destroy');
        Route::get('/{expense}/print', [ExpenseController::class, 'print'])->middleware('permission:expenses.view')->name('print');
    });

    // Staff Module
    Route::prefix('staff')->name('staff.')->group(function (): void {
        Route::get('/', [StaffController::class, 'index'])->middleware('permission:staff.view')->name('index');
        Route::post('/', [StaffController::class, 'store'])->middleware('permission:staff.manage')->name('store');
        Route::get('/attendance', [StaffController::class, 'attendance'])->middleware('permission:staff.manage')->name('attendance');
        Route::post('/attendance', [StaffController::class, 'saveAttendance'])->middleware('permission:staff.manage')->name('attendance.save');
        Route::get('/salaries', [StaffController::class, 'salaries'])->middleware('permission:staff.salary')->name('salaries');
        Route::post('/salaries/generate', [StaffController::class, 'generateSalaries'])->middleware('permission:staff.salary')->name('salaries.generate');
        Route::post('/salaries/pay', [StaffController::class, 'paySalary'])->middleware('permission:staff.salary')->name('salaries.pay');
        Route::get('/{staff}', [StaffController::class, 'show'])->middleware('permission:staff.view')->name('show');
        Route::put('/{staff}', [StaffController::class, 'update'])->middleware('permission:staff.manage')->name('update');
    });

    // Reports & Police Reporting Module
    Route::prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('index');
        Route::get('/pdf', [ReportController::class, 'pdf'])->middleware('permission:reports.view')->name('pdf');
        Route::get('/excel', [ReportController::class, 'excel'])->middleware('permission:reports.view')->name('excel');

        Route::get('/police', [PoliceReportController::class, 'index'])->middleware('permission:reports.police')->name('police');
        Route::get('/police/pdf', [PoliceReportController::class, 'pdf'])->middleware('permission:reports.police')->name('police.pdf');
        Route::get('/police/excel', [PoliceReportController::class, 'excel'])->middleware('permission:reports.police')->name('police.excel');
    });

    // Settings, Users & Roles
    Route::get('/settings', [SettingController::class, 'index'])->middleware('permission:settings.manage')->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');

    Route::prefix('users')->name('users.')->middleware('permission:users.manage')->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('roles')->name('roles.')->middleware('permission:users.manage')->group(function (): void {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::put('/{role}', [RoleController::class, 'update'])->name('update');
    });
});
