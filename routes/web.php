<?php

use App\Http\Controllers\Web\AdminAuditController;
use App\Http\Controllers\Web\AdminCompanyController;
use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AdminFraudController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\EmployeeDashboardController;
use App\Http\Controllers\Web\EmployeeDisputeController;
use App\Http\Controllers\Web\HrDashboardController;
use App\Http\Controllers\Web\HrStaffController;
use App\Http\Controllers\Web\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('welcome');

Route::get('email/verify/{id}/{hash}', function () {
    abort(501, 'Email verification handler not yet implemented.');
})->middleware('signed')->name('verification.verify');

/* ---------------- Auth ---------------- */
Route::middleware('guest')->group(function () {
    Route::get ('login',    [AuthController::class, 'showLogin'])->name('login');
    Route::post('login',    [AuthController::class, 'login']);
    Route::get ('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register']);
});

Route::post('logout', [AuthController::class, 'logout'])
    ->middleware('auth')->name('logout');

/* ---------------- Profile (all authenticated users) ---------------- */
Route::middleware('auth')->prefix('profile')->name('profile.')->group(function () {
    Route::get    ('',                [ProfileController::class, 'edit'])->name('edit');
    Route::patch  ('',                [ProfileController::class, 'update'])->name('update');
    Route::delete ('',                [ProfileController::class, 'destroy'])->name('destroy');
    Route::post   ('password',        [ProfileController::class, 'updatePassword'])->name('password');
    Route::post   ('identity',        [ProfileController::class, 'submitIdentity'])->name('identity');
    Route::post   ('2fa/enable',      [ProfileController::class, 'enable2fa'])->name('2fa.enable');
    Route::post   ('2fa/confirm',     [ProfileController::class, 'confirm2fa'])->name('2fa.confirm');
    Route::post   ('2fa/disable',     [ProfileController::class, 'disable2fa'])->name('2fa.disable');
});

/* ---------------- Admin ---------------- */
Route::middleware(['auth', 'role:system_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('',                            [AdminController::class, 'dashboard'])->name('dashboard');

    // Companies
    Route::get  ('companies',                              [AdminCompanyController::class, 'index'])->name('companies.index');
    Route::get  ('companies/create',                       [AdminCompanyController::class, 'create'])->name('companies.create');
    Route::post ('companies',                              [AdminCompanyController::class, 'store'])->name('companies.store');
    Route::get  ('companies/{company:uuid}',               [AdminCompanyController::class, 'show'])->name('companies.show');
    Route::get  ('companies/{company:uuid}/edit',          [AdminCompanyController::class, 'edit'])->name('companies.edit');
    Route::patch('companies/{company:uuid}',               [AdminCompanyController::class, 'update'])->name('companies.update');
    Route::post ('companies/{company:uuid}/suspend',       [AdminCompanyController::class, 'suspend'])->name('companies.suspend');
    Route::post ('companies/{company:uuid}/activate',      [AdminCompanyController::class, 'activate'])->name('companies.activate');

    // Head HR per company
    Route::post  ('companies/{company:uuid}/head-hr',                 [AdminCompanyController::class, 'appointHeadHr'])->name('companies.head-hr.appoint');
    Route::delete('companies/{company:uuid}/head-hr/{profile}',       [AdminCompanyController::class, 'revokeHeadHr'])->name('companies.head-hr.revoke');

    // Standard HR per company
    Route::post('companies/{company:uuid}/hr/{profile}/suspend',   [AdminCompanyController::class, 'suspendHr'])->name('companies.hr.suspend');
    Route::post('companies/{company:uuid}/hr/{profile}/reinstate', [AdminCompanyController::class, 'reinstateHr'])->name('companies.hr.reinstate');
    Route::post('companies/{company:uuid}/hr/{profile}/promote',   [AdminCompanyController::class, 'promoteHr'])->name('companies.hr.promote');

    // Fraud + audit
    Route::get  ('fraud',              [AdminFraudController::class, 'index'])->name('fraud.index');
    Route::get  ('fraud/{flag}',       [AdminFraudController::class, 'show'])->name('fraud.show');
    Route::patch('fraud/{flag}',       [AdminFraudController::class, 'update'])->name('fraud.update');
    Route::get  ('audit',              [AdminAuditController::class, 'index'])->name('audit.index');
    Route::post ('audit/verify',       [AdminAuditController::class, 'verify'])->name('audit.verify');

    // Identity verification queue
    Route::get  ('identity-claims',                       [\App\Http\Controllers\Web\AdminIdentityController::class, 'index'])->name('identity.index');
    Route::get  ('identity-claims/{claim}',               [\App\Http\Controllers\Web\AdminIdentityController::class, 'show'])->name('identity.show');
    Route::get  ('identity-claims/{claim}/photo',         [\App\Http\Controllers\Web\AdminIdentityController::class, 'photo'])->name('identity.photo');
    Route::post ('identity-claims/{claim}/verify-nrb',    [\App\Http\Controllers\Web\AdminIdentityController::class, 'verifyNrb'])->name('identity.verify-nrb');
    Route::post ('identity-claims/{claim}/approve',       [\App\Http\Controllers\Web\AdminIdentityController::class, 'approve'])->name('identity.approve');
    Route::post ('identity-claims/{claim}/reject',        [\App\Http\Controllers\Web\AdminIdentityController::class, 'reject'])->name('identity.reject');

    // Disputes review
    Route::get  ('disputes',                              [\App\Http\Controllers\Web\AdminDisputeController::class, 'index'])->name('disputes.index');
    Route::get  ('disputes/{dispute:uuid}',               [\App\Http\Controllers\Web\AdminDisputeController::class, 'show'])->name('disputes.show');
    Route::post ('disputes/{dispute:uuid}/review',        [\App\Http\Controllers\Web\AdminDisputeController::class, 'review'])->name('disputes.review');
    Route::post ('disputes/{dispute:uuid}/resolve',       [\App\Http\Controllers\Web\AdminDisputeController::class, 'resolve'])->name('disputes.resolve');
});

/* ---------------- HR ---------------- */
Route::middleware(['auth', 'role:hr,head_hr,system_admin'])->prefix('hr')->name('hr.')->group(function () {
    Route::get ('',                          [HrDashboardController::class, 'dashboard'])->name('dashboard');
    Route::get ('experiences/create',        [HrDashboardController::class, 'createExperience'])->name('experiences.create');
    Route::post('experiences',               [HrDashboardController::class, 'storeExperience'])->name('experiences.store');
    Route::view('experiences',               'hr.experiences.index')->name('experiences.index');
    Route::post('search',                    [HrDashboardController::class, 'search'])->name('search');
    Route::post('switch-company',            [HrDashboardController::class, 'switchCompany'])->name('switch-company');

    // Head HR self-finalize their own auto-created draft (only)
    Route::get ('my-head-hr-record',         [HrDashboardController::class, 'headHrDraftForm'])->name('head-hr-draft.form');
    Route::post('my-head-hr-record',         [HrDashboardController::class, 'headHrDraftFinalize'])->name('head-hr-draft.finalize');

    // Termination + active employees
    Route::get ('experiences/active',                     [HrDashboardController::class, 'activeEmployees'])->name('experiences.active');
    Route::get ('experiences/{experience:uuid}/terminate',[HrDashboardController::class, 'terminateForm'])->name('experiences.terminate-form');
    Route::post('experiences/{experience:uuid}/terminate',[HrDashboardController::class, 'terminate'])->name('experiences.terminate');

    // Head HR (and admin) staff management
    Route::get  ('staff',                       [HrStaffController::class, 'index'])->name('staff.index');
    Route::get  ('staff/create',                [HrStaffController::class, 'create'])->name('staff.create');
    Route::post ('staff',                       [HrStaffController::class, 'store'])->name('staff.store');
    Route::post ('staff/{profile}/suspend',     [HrStaffController::class, 'suspend'])->name('staff.suspend');
    Route::post ('staff/{profile}/reinstate',   [HrStaffController::class, 'reinstate'])->name('staff.reinstate');
    Route::post ('staff/{profile}/promote',     [HrStaffController::class, 'promote'])->name('staff.promote');
    Route::post ('staff/{profile}/revoke',      [HrStaffController::class, 'revoke'])->name('staff.revoke');
});

/* ---------------- "My account" pages — open to ANY signed-in user ----------------
   /me shows the user's own work history (keyed by their National ID), regardless
   of whether they currently hold an HR role. A revoked HR is still a person, and
   their personal records belong to them. */
Route::middleware('auth')->prefix('me')->name('me.')->group(function () {
    Route::get ('',          [EmployeeDashboardController::class, 'dashboard'])->name('dashboard');
    Route::get ('disputes',  [EmployeeDashboardController::class, 'disputes'])->name('disputes');

    Route::get ('disputes/{experience:uuid}/new',  [EmployeeDisputeController::class, 'create'])->name('disputes.create');
    Route::post('disputes/{experience:uuid}',      [EmployeeDisputeController::class, 'store'])->name('disputes.store');
});
