<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceImportController;
use App\Http\Controllers\JournalTypeController;
use App\Http\Controllers\LandlordBankAccountController;
use App\Http\Controllers\LandlordController;
use App\Http\Controllers\LicenceController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyDetailsController;
use App\Http\Controllers\RentalPortfolioController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StatementController;
use App\Http\Controllers\TenantAttachmentController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TenantPersonController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UnitLeaseController;
use App\Http\Controllers\UnitLeaseDocumentController;
use App\Http\Controllers\UserRoleController;
use App\Http\Controllers\UtilityProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);

    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    // Password Reset Routes
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');
});

Route::match(['get', 'post'], '/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// Email Verification Routes (guest — user must not be logged in)
Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed'])
    ->name('verification.verify');
Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
    ->middleware(['throttle:6,1'])
    ->name('verification.send');

// Authenticated Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

// Profile Routes (accessible even when unverified after email change)
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'showPasswordResetForm'])->name('profile.password');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});

// Role Management Routes (Role Manager only)
Route::middleware(['auth', 'verified'])->prefix('roles')->name('roles.')->group(function () {
    Route::get('/', [RoleController::class, 'index'])->name('index');
    Route::post('/', [RoleController::class, 'store'])->name('store');
    Route::put('/{role}', [RoleController::class, 'update'])->name('update');
    Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
});

// User Role Assignment Routes (Role Manager only)
Route::middleware(['auth', 'verified'])->prefix('user-roles')->name('user-roles.')->group(function () {
    Route::get('/', [UserRoleController::class, 'index'])->name('index');
    Route::post('/bulk-update', [UserRoleController::class, 'bulkUpdate'])->name('bulk-update');
    Route::put('/{user}', [UserRoleController::class, 'update'])->name('update');
    Route::delete('/{user}', [UserRoleController::class, 'destroy'])->name('destroy');
});

// Manual licence management (Role Manager only)
Route::middleware(['auth', 'verified'])->prefix('licences')->name('licences.')->group(function () {
    Route::get('/', [LicenceController::class, 'index'])->name('index');
    Route::put('/{user}', [LicenceController::class, 'update'])->name('update');
});

// Rental portfolios (Property Managers; Role Managers can allocate across users)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('rental-portfolios', RentalPortfolioController::class);
});

// Property Manager portfolio
Route::middleware(['auth', 'verified'])->group(function () {
    Route::put('portfolio/active', [PortfolioController::class, 'updateActive'])->name('portfolio.active');
    Route::post('portfolio/rental-portfolios', [PortfolioController::class, 'storeOwn'])->name('portfolio.rental-portfolios.store');
    Route::put('portfolio/rental-portfolios/{rentalPortfolio}', [PortfolioController::class, 'updateOwn'])->name('portfolio.rental-portfolios.update');
    Route::delete('portfolio/rental-portfolios/{rentalPortfolio}', [PortfolioController::class, 'destroyOwn'])->name('portfolio.rental-portfolios.destroy');
    Route::put('portfolio/nickname', [PortfolioController::class, 'updateNickname'])->name('portfolio.nickname');
    Route::resource('banks', BankController::class)->except(['show', 'create', 'edit']);
    Route::resource('managers', ManagerController::class)->except(['show', 'create', 'edit']);
    Route::put('invoices/utility-profile', [InvoiceController::class, 'updateUtilityProfile'])->name('invoices.utility-profile.update');
    Route::resource('invoices', InvoiceController::class)->only(['create', 'store', 'show', 'edit', 'update']);
    Route::get('statements', [StatementController::class, 'create'])->name('statements.create');
    Route::get('statements/account', [StatementController::class, 'show'])->name('statements.show');
    Route::redirect('journal-types', '/debit-types');
    Route::get('debit-types', [JournalTypeController::class, 'debits'])->name('debit-types.index');
    Route::get('credit-types', [JournalTypeController::class, 'credits'])->name('credit-types.index');
    Route::get('utility-types', [JournalTypeController::class, 'utilities'])->name('utility-types.index');
    Route::resource('utility-profiles', UtilityProfileController::class)->except(['create', 'edit']);
    Route::get('journal-types/{journalType}/configure', [JournalTypeController::class, 'configure'])->name('journal-types.configure');
    Route::put('journal-types/{journalType}/tariff', [JournalTypeController::class, 'updateTariff'])->name('journal-types.tariff.update');
    Route::resource('journal-types', JournalTypeController::class)->only(['store', 'update', 'destroy']);
    Route::resource('landlords', LandlordController::class);
    Route::post('landlords/{landlord}/bank-accounts', [LandlordBankAccountController::class, 'store'])->name('landlords.bank-accounts.store');
    Route::get('landlords/{landlord}/bank-accounts/{bankAccount}/edit', [LandlordBankAccountController::class, 'edit'])->name('landlords.bank-accounts.edit');
    Route::put('landlords/{landlord}/bank-accounts/{bankAccount}', [LandlordBankAccountController::class, 'update'])->name('landlords.bank-accounts.update');
    Route::delete('landlords/{landlord}/bank-accounts/{bankAccount}', [LandlordBankAccountController::class, 'destroy'])->name('landlords.bank-accounts.destroy');
    Route::resource('properties', PropertyController::class);
    Route::get('properties/{property}/units/create', [PropertyController::class, 'createUnit'])->name('properties.units.create');
    Route::get('properties/{property}/units/check-address', [PropertyController::class, 'checkUnitAddress'])
        ->middleware('throttle:60,1')
        ->name('properties.units.check-address');
    Route::post('properties/{property}/units', [PropertyController::class, 'storeUnit'])->name('properties.units.store');
    Route::get('properties/{property}/units/{unit}', [PropertyController::class, 'showUnit'])->name('properties.units.show');
    Route::get('properties/{property}/units/{unit}/edit', [PropertyController::class, 'editUnit'])->name('properties.units.edit');
    Route::put('properties/{property}/units/{unit}', [PropertyController::class, 'updateUnit'])->name('properties.units.update');
    Route::get('property-details', [PropertyDetailsController::class, 'index'])->name('property-details.index');
    Route::get('property-details/create', [PropertyDetailsController::class, 'create'])->name('property-details.create');
    Route::post('property-details', [PropertyDetailsController::class, 'store'])->name('property-details.store');
    Route::get('property-details/check-address', [PropertyDetailsController::class, 'checkAddress'])
        ->middleware('throttle:60,1')
        ->name('property-details.check-address');
    Route::get('property-details/rental-ids', [PropertyDetailsController::class, 'rentalIds'])->name('property-details.rental-ids');
    Route::get('property-details/rental-ids/{unitLease}/edit', [UnitLeaseController::class, 'edit'])->name('property-details.rental-ids.edit');
    Route::put('property-details/rental-ids/{unitLease}', [UnitLeaseController::class, 'update'])->name('property-details.rental-ids.update');
    Route::get('property-details/rental-ids/{unitLease}/invoices/import', [InvoiceImportController::class, 'create'])->name('property-details.rental-ids.invoices.import');
    Route::post('property-details/rental-ids/{unitLease}/invoices/import', [InvoiceImportController::class, 'store'])->name('property-details.rental-ids.invoices.import.store');
    Route::get('property-details/{property}', [PropertyDetailsController::class, 'show'])->name('property-details.show');
    Route::resource('units', UnitController::class)->except(['show']);
    Route::put('units/{unit}/utility-profile', [UnitController::class, 'updateUtilityProfile'])->name('units.utility-profile.update');
    Route::post('units/{unit}/start-new-lease', [UnitController::class, 'startNewLease'])->name('units.start-new-lease');
    Route::post('units/{unit}/deactivate', [UnitController::class, 'deactivate'])->name('units.deactivate');
    Route::post('units/{unit}/delete-lease', [UnitController::class, 'deleteLease'])->name('units.delete-lease');
    Route::post('units/{unit}/lease-documents', [UnitLeaseDocumentController::class, 'store'])->name('units.lease-documents.store');
    Route::get('units/{unit}/lease-documents/{document}', [UnitLeaseDocumentController::class, 'download'])->name('units.lease-documents.download');
    Route::get('units/{unit}/lease-documents/{document}/preview', [UnitLeaseDocumentController::class, 'preview'])->name('units.lease-documents.preview');
    Route::delete('units/{unit}/lease-documents/{document}', [UnitLeaseDocumentController::class, 'destroy'])->name('units.lease-documents.destroy');
    Route::resource('tenants', TenantController::class);
    Route::post('tenants/{tenant}/people', [TenantPersonController::class, 'store'])->name('tenants.people.store');
    Route::put('tenants/{tenant}/people/{person}', [TenantPersonController::class, 'update'])->name('tenants.people.update');
    Route::delete('tenants/{tenant}/people/{person}', [TenantPersonController::class, 'destroy'])->name('tenants.people.destroy');
    Route::post('tenants/{tenant}/attachments', [TenantAttachmentController::class, 'store'])->name('tenants.attachments.store');
    Route::get('tenants/{tenant}/attachments/{attachment}', [TenantAttachmentController::class, 'download'])->name('tenants.attachments.download');
    Route::get('tenants/{tenant}/attachments/{attachment}/preview', [TenantAttachmentController::class, 'preview'])->name('tenants.attachments.preview');
    Route::delete('tenants/{tenant}/attachments/{attachment}', [TenantAttachmentController::class, 'destroy'])->name('tenants.attachments.destroy');
});
