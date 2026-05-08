<?php

use App\Http\Controllers\Api\V1\AuditController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\DisputeController;
use App\Http\Controllers\Api\V1\ExperienceController;
use App\Http\Controllers\Api\V1\FraudController;
use App\Http\Controllers\Api\V1\HrController;
use App\Http\Controllers\Api\V1\TwoFactorController;
use App\Http\Controllers\Api\V1\VerificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    /* ---------------- public ---------------- */
    Route::post('auth/register',         [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('auth/login',            [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('auth/forgot-password',  [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('auth/reset-password',   [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');

    /* --------- 2FA challenge (challenge token only) --------- */
    Route::middleware(['auth:sanctum', 'ability:2fa-challenge'])->group(function () {
        Route::post('auth/2fa/challenge', [TwoFactorController::class, 'challenge']);
    });

    /* ---------------- authenticated ---------------- */
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me',      [AuthController::class, 'me']);

        Route::post('auth/2fa/enable',  [TwoFactorController::class, 'enable']);
        Route::post('auth/2fa/confirm', [TwoFactorController::class, 'confirm']);
        Route::post('auth/2fa/disable', [TwoFactorController::class, 'disable']);

        /* ---------------- Companies ---------------- */
        Route::get   ('companies',                   [CompanyController::class, 'index']);
        Route::post  ('companies',                   [CompanyController::class, 'store'])->middleware('role:system_admin');
        Route::get   ('companies/{company:uuid}',    [CompanyController::class, 'show']);
        Route::patch ('companies/{company:uuid}',    [CompanyController::class, 'update']);
        Route::post  ('companies/{company:uuid}/suspend',  [CompanyController::class, 'suspend'])->middleware('role:system_admin');
        Route::post  ('companies/{company:uuid}/activate', [CompanyController::class, 'activate'])->middleware('role:system_admin');

        /* ---------------- HR ---------------- */
        Route::get  ('companies/{company:uuid}/hr',                      [HrController::class, 'index']);
        Route::post ('companies/{company:uuid}/hr',                      [HrController::class, 'store']);
        Route::post ('companies/{company:uuid}/hr/{hrProfile}/suspend',  [HrController::class, 'suspend']);
        Route::post ('companies/{company:uuid}/hr/{hrProfile}/reinstate',[HrController::class, 'reinstate']);
        Route::post ('companies/{company:uuid}/hr/{hrProfile}/promote',  [HrController::class, 'promote']);
        Route::post ('companies/{company:uuid}/head-hr',                 [HrController::class, 'appointHead']);
        Route::delete('companies/{company:uuid}/head-hr/{headHrProfile}',[HrController::class, 'revokeHead']);

        /* ---------------- Experiences ---------------- */
        Route::get  ('experiences',                                [ExperienceController::class, 'index']);
        Route::post ('companies/{company:uuid}/experiences',       [ExperienceController::class, 'store']);
        Route::get  ('experiences/{experience:uuid}',              [ExperienceController::class, 'show']);
        Route::post ('experiences/{experience:uuid}/terminate',    [ExperienceController::class, 'terminate']);

        /* ---------------- Verification / Search ---------------- */
        Route::post ('verifications/search',  [VerificationController::class, 'search']);
        Route::get  ('me/history',            [VerificationController::class, 'selfHistory']);

        /* ---------------- Disputes ---------------- */
        Route::get  ('disputes',                                  [DisputeController::class, 'index']);
        Route::post ('experiences/{experience:uuid}/disputes',    [DisputeController::class, 'store']);
        Route::post ('disputes/{dispute:uuid}/resolve',           [DisputeController::class, 'resolve']);

        /* ---------------- Audit ---------------- */
        Route::get  ('audit/logs',           [AuditController::class, 'index']);
        Route::get  ('audit/verify-chain',   [AuditController::class, 'verifyChain']);
        Route::get  ('audit/export',         [AuditController::class, 'export']);

        /* ---------------- Fraud ---------------- */
        Route::get  ('fraud/flags',                  [FraudController::class, 'index']);
        Route::post ('fraud/flags/{flag}/assign',    [FraudController::class, 'assign']);
        Route::post ('fraud/flags/{flag}/resolve',   [FraudController::class, 'resolve']);
    });
});
