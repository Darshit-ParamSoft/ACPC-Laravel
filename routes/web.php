<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AuthSettingController;
use App\Http\Controllers\FormMasterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ModuleMasterController;
use App\Http\Controllers\RoleMasterController;
use App\Http\Controllers\UniversityMasterController;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Standard Auth Routes (includes login, register, password reset, etc.)
// Standard Auth Routes

/* all cache clear route start */

Route::get('/clear', function () {
    \Illuminate\Support\Facades\Artisan::call('cache:clear');
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    \Illuminate\Support\Facades\Artisan::call('config:cache');
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    return "Cleared!";
});
/* all cache clear route end */

// In web.php
Auth::routes(); 

// Captcha route
Route::get('/captcha', [LoginController::class, 'generateCaptcha'])->name('captcha');

// Email OTP routes
Route::get('/otp-verify', [LoginController::class, 'showOtpForm'])->name('otp.form');
Route::post('/otp-verify', [LoginController::class, 'verifyOtp'])->name('otp.verify');
Route::post('/otp-resend', [LoginController::class, 'resendOtp'])->name('otp.resend');

// Mobile OTP routes
Route::get('/mobile-otp-verify', [LoginController::class, 'showMobileOtpForm'])
    ->name('mobile.otp.form');
Route::post('/mobile-otp-verify', [LoginController::class, 'verifyMobileOtp'])
    ->name('mobile.otp.verify');

// Two Factor routes
Route::get('/two-factor', [LoginController::class, 'showTwoFactorForm'])->name('twofa.form');
Route::get('/two-factor-verify', [LoginController::class, 'showTwoFactorVerify'])->name('twofa.verify.form');
Route::post('/two-factor', [LoginController::class, 'verifyTwoFactor'])->name('twofa.verify');

// Home route
Route::get('/', [HomeController::class, 'root'])->name('home');
// Language Translation
Route::get('index/{locale}', [HomeController::class, 'lang']);

Route::post('/formsubmit', [HomeController::class, 'FormSubmit'])->name('FormSubmit');

// Route::get('/settings', [AuthSettingController::class, 'index'])->name('authsettings');
// Route::put('settings', [AuthSettingController::class, 'update'])->name('settings.update');

// Role Master Routes
Route::get('roles', [RoleMasterController::class, 'index'])->name('roles.index');
Route::get('roles/create', [RoleMasterController::class, 'create'])->name('roles.create');
Route::post('roles', [RoleMasterController::class, 'store'])->name('roles.store');
Route::get('roles/{id}', [RoleMasterController::class, 'show'])->name('roles.show');
Route::get('roles/{id}/edit', [RoleMasterController::class, 'edit'])->name('roles.edit');
Route::put('roles/{id}', [RoleMasterController::class, 'update'])->name('roles.update');
Route::delete('roles/{id}', [RoleMasterController::class, 'destroy'])->name('roles.destroy');
// Role priority page
// Role priority
Route::get('roles/priority', [RoleMasterController::class, 'priority'])->name('roles.priority');
// Route to get the current role priority
Route::get('roleMaster/GetRolePriority', [RoleMasterController::class, 'getRolePriority']);

// Route to save the updated role priority
Route::post('roleMaster/SavePriority', [RoleMasterController::class, 'saveRolePriority']);
// Permission Routes
Route::get('roles/{id}/permissions', [RoleMasterController::class, 'permissions'])->name('roles.permissions');
Route::post('roles/store-permissions', [RoleMasterController::class, 'storePermissions'])->name('roles.store-permissions');
Route::get('roles/{id}/edit-permissions', [RoleMasterController::class, 'editPermissions'])->name('roles.edit-permissions');
Route::put('roles/{id}/update-permissions', [RoleMasterController::class, 'updatePermissions'])->name('roles.update-permissions');




// AJAX Routes
Route::post('roles/check-priority', [RoleMasterController::class, 'checkPriority'])->name('roles.check-priority');
Route::get('forms/get', [RoleMasterController::class, 'getForms'])->name('forms.get');
Route::get('forms/get-with-permissions/{id}', [RoleMasterController::class, 'getFormsWithPermissions'])->name('forms.get-with-permissions');
Route::post('roles/check-role-name', function (Request $request) {
    $exists = \App\Models\RoleMaster::where('role_name', $request->role_name)
        ->whereNull('deleted_date')
        ->exists();

    return response()->json(['exists' => $exists]);
})->name('roles.check-role-name');

Route::resource('forms', FormMasterController::class);
Route::post('delete-forms', [FormMasterController::class, 'destroy'])->name('delete-forms');
Route::post('edit-forms', [FormMasterController::class, 'edit'])->name('edit-forms');


Route::get('/form-master/get-menu-priority', [FormMasterController::class, 'getMenuPriority']);
Route::post('/form-master/save-menu-priority', [FormMasterController::class, 'saveMenuPriority']);


Route::resource('universities', UniversityMasterController::class);

// If you want to keep your additional routes:
Route::post('delete-universities', [UniversityMasterController::class, 'destroy'])
    ->name('delete-universities');
Route::post('edit-universities', [UniversityMasterController::class, 'edit'])
    ->name('edit-universities');

Route::prefix('AuthPasswordSetting')->group(function () {

    // PAGE (Blade view)
    Route::get('/', [AuthSettingController::class, 'index'])
        ->name('auth.settings');

    // AJAX APIs
    Route::get('/GetAuthenticationSettings', [AuthSettingController::class, 'getAuthenticationSettings'])
        ->name('getAuthenticationSettings');

    Route::post('/UpdateAuthenticationSettings', [AuthSettingController::class, 'updateAuthenticationSettings'])
        ->name('updateAuthenticationSettings');

    Route::get('/GetPasswordRules', [AuthSettingController::class, 'getPasswordRules'])
        ->name('getPasswordRules');

    Route::post('/UpdatePasswordRules', [AuthSettingController::class, 'updatePasswordRules'])
        ->name('updatePasswordRules');

    Route::post('/EmailConfig/Save', [AuthSettingController::class, 'saveEmailConfig'])
        ->name('emailConfig.save');

    Route::get('/EmailConfig/Get', [AuthSettingController::class, 'getEmailConfig'])
        ->name('emailConfig.get');
});





// Catch-all Route for SPA
Route::get('{any}', [HomeController::class, 'index'])->where('any', '.*');
