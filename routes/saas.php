<?php

use App\Http\Controllers\Saas\AccountController;
use App\Http\Controllers\Saas\BillingController;
use App\Http\Controllers\Saas\FileController;
use App\Http\Controllers\Saas\PlatformController;
use App\Http\Controllers\Saas\SignupController;
use App\Http\Controllers\Saas\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/pricing', [SignupController::class, 'pricing'])->name('saas.pricing');
Route::get('/register', [SignupController::class, 'form'])->name('register');
Route::post('/register', [SignupController::class, 'store'])->middleware('throttle:5,1');
Route::get('/auth/google/signup', [\App\Http\Controllers\Auth\GoogleRegistrationController::class, 'start'])->middleware('throttle:10,1')->name('google.signup');
Route::get('/saas/workspace/{slug}', [SignupController::class, 'workspace'])->name('saas.workspace');
Route::get('/ats-app/{slug}/manifest.webmanifest', [\App\Http\Controllers\Saas\AppInstallationController::class, 'manifest'])
    ->where('slug', '[a-z0-9][a-z0-9-]{1,49}')->name('saas.app.manifest');
Route::get('/saas-files/{workspace}/{path}', [FileController::class, 'show'])->where('path', '.*')->name('saas.files');
Route::post('/webhooks/billing', [BillingController::class, 'webhook'])->name('saas.billing.webhook');
// Keep the registered Microsoft callback URL; only platform administrators may complete it.
Route::get('/account/integrations/microsoft/callback', [\App\Http\Controllers\Saas\MicrosoftReplyInboxController::class, 'callback'])->middleware('auth:platform')->name('saas.microsoft.callback');
Route::middleware('auth')->group(function () {
    Route::get('/account/subscription', [\App\Http\Controllers\Saas\SubscriptionController::class, 'index'])->name('saas.subscription');
    Route::post('/account/subscription/request-plan', [AccountController::class, 'requestPlan'])->middleware('throttle:5,60')->name('saas.request-plan');
    Route::post('/account/subscription/checkout', [BillingController::class, 'checkout'])->middleware('throttle:10,1')->name('saas.billing.checkout');
    Route::post('/account/subscription/confirm-payment', [BillingController::class, 'confirm'])->middleware('throttle:15,1')->name('saas.billing.confirm');
    Route::post('/account/subscription/stop-renewal', [BillingController::class, 'stopRenewal'])->middleware('throttle:10,1')->name('saas.billing.stop-renewal');
    Route::get('/email/verify', [VerificationController::class, 'show'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1,verification-link:'])->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'resend'])->middleware('throttle:6,1,verification-send:')->name('verification.send');
});
Route::prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('login', [PlatformController::class, 'loginForm'])->name('login');
    Route::post('login', [PlatformController::class, 'login'])->middleware('throttle:5,1');
    Route::middleware('auth:platform')->group(function () {
        Route::post('tenants/{tenant}/login-as', [PlatformController::class, 'loginAsClient'])->middleware('throttle:10,1')->name('tenants.login-as');
        Route::post('tenants/{tenant}/features', [PlatformController::class, 'updateTenantFeatures'])
    ->name('tenants.features');
        Route::post('tenants/{tenant}/signing-sender', [PlatformController::class, 'updateSigningSender'])
            ->middleware('throttle:6,1')->name('tenants.signing-sender');
        Route::post('tenants/{tenant}/signing-credits', [PlatformController::class, 'updateSigningCredits'])
            ->name('tenants.signing-credits');
        Route::post('exit-client', [PlatformController::class, 'exitClient'])->name('exit-client');
        Route::get('/', [PlatformController::class, 'dashboard'])->name('dashboard');
        Route::get('clients', [PlatformController::class, 'clients'])->name('clients');
        Route::get('activity', [PlatformController::class, 'activity'])->name('activity');
        Route::get('job-boards', [PlatformController::class, 'jobBoards'])->name('job-boards');
        Route::get('requests', [PlatformController::class, 'requests'])->name('requests');
        Route::get('enquiries', [PlatformController::class, 'enquiries'])->name('enquiries');
        Route::get('enquiries/{enquiry}', [PlatformController::class, 'enquiry'])->whereNumber('enquiry')->name('enquiries.show');
        Route::post('logout', [PlatformController::class, 'logout'])->name('logout');
        Route::get('tenants/{tenant}', [PlatformController::class, 'tenant'])->name('tenants.show');
        Route::delete('tenants/{tenant}', [PlatformController::class, 'deleteTenant'])->middleware('throttle:5,1')->name('tenants.destroy');
        Route::put('tenants/{tenant}', [PlatformController::class, 'updateTenant'])->name('tenants.update');
        Route::post('tenants/{tenant}/extend', [PlatformController::class, 'extend'])->name('tenants.extend');
        Route::post('tenants/{tenant}/plan', [PlatformController::class, 'changePlan'])->name('tenants.plan');
        Route::post('tenants/{tenant}/verify-owner', [PlatformController::class, 'verifyOwner'])->name('tenants.verify-owner');
        Route::get('plans', [PlatformController::class, 'plans'])->name('plans');
        Route::post('plans', [PlatformController::class, 'savePlan'])->name('plans.store');
        Route::put('plans/{plan}', [PlatformController::class, 'savePlan'])->name('plans.update');
        Route::delete('plans/{plan}', [PlatformController::class, 'deletePlan'])->name('plans.destroy');
        Route::get('profile', [PlatformController::class, 'profile'])->name('profile');
        Route::put('profile', [PlatformController::class, 'updateProfile'])->middleware('throttle:10,1')->name('profile.update');
        Route::put('profile/password', [PlatformController::class, 'updatePassword'])->middleware('throttle:5,1')->name('profile.password');
        Route::get('admins', [PlatformController::class, 'admins'])->name('admins');
        Route::post('admins', [PlatformController::class, 'createAdmin'])->middleware('throttle:5,1')->name('admins.store');
        Route::post('settings/trustii', [PlatformController::class, 'saveTrustii'])->middleware('throttle:10,1')->name('trustii.save');
        Route::post('settings/telephony', [PlatformController::class, 'saveTelephony'])->name('telephony.save');
        Route::post('tenants/{tenant}/telephony', [PlatformController::class, 'saveClientTelephony'])->name('tenants.telephony');
        Route::post('tenants/{tenant}/imap', [PlatformController::class, 'saveClientImap'])->middleware('throttle:10,1')->name('tenants.imap');
        Route::post('tenants/{tenant}/smtp', [PlatformController::class, 'saveClientSmtp'])->middleware('throttle:10,1')->name('tenants.smtp');
        Route::post('tenants/{tenant}/outlook/connect', [\App\Http\Controllers\Saas\MicrosoftReplyInboxController::class, 'connect'])->middleware('throttle:10,1')->name('tenants.outlook.connect');
        Route::delete('tenants/{tenant}/outlook', [\App\Http\Controllers\Saas\MicrosoftReplyInboxController::class, 'disconnect'])->middleware('throttle:10,1')->name('tenants.outlook.disconnect');
        Route::post('tenants/{tenant}/microsoft-inbox', [PlatformController::class, 'saveClientMicrosoftInbox'])->middleware('throttle:10,1')->name('tenants.microsoft-inbox');
        Route::get('settings', [PlatformController::class, 'settings'])->name('settings');
        Route::post('settings', [PlatformController::class, 'saveSettings'])->name('settings.save');
    });
});
