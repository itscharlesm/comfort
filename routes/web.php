<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\LoginController;
use App\Http\Controllers\MainController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ManagementController;
use App\Http\Controllers\ProfilingController;
use App\Http\Controllers\LocationController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// ----------------------------------------------------LOGIN PAGE---------------------------------------------------------------------- //
// LOGIN PAGE
Route::get('/', [MainController::class, 'login']);
// LOGIN FUNCTIONS
Route::post('/validate', [LoginController::class, 'validate_user']);
Route::post('/forgot/password', [LoginController::class, 'account_forgot_password']);
Route::get('logout', [LoginController::class, 'logout']);
// ----------------------------------------------------LOGIN PAGE---------------------------------------------------------------------- //

// -----------------------------------------------------ADMIN SIDE--------------------------------------------------------------------- //
// HOME
Route::get('admin/home', [AdminController::class, 'home']);
// ------------------------------------------------------------------------------------------------------------------------------------ //

// ------------------------------------------------------------------------------------------------------------------------------------ //
// ANNOUNCEMENTS
Route::post('admin/announcement/save', [AnnouncementController::class, 'save']);
Route::post('admin/announcement/delete/{ann_uuid}', [AnnouncementController::class, 'delete']);
// ------------------------------------------------------------------------------------------------------------------------------------ //

// ------------------------------------------------------------------------------------------------------------------------------------ //
// ACCOUNT
Route::get('admin/account', [UserController::class, 'account']);
Route::post('admin/account/update', [UserController::class, 'account_update']);
Route::post('admin/account/address/add', [UserController::class, 'account_address_add']);
Route::post('admin/account/address/edit', [UserController::class, 'account_address_edit']);
Route::post('admin/account/update/password', [UserController::class, 'account_update_password']);
// ------------------------------------------------------------------------------------------------------------------------------------ //

// ------------------------------------------------------------------------------------------------------------------------------------ //
// MESSAGES
Route::get('messages', [MessageController::class, 'main']);
Route::get('messages/chat/{mesg_group_id}', [MessageController::class, 'personal']);
Route::post('messages/chat/{mesg_group_id}/rename', [MessageController::class, 'renameGroup']);
Route::post('messages/chat/{mesg_group_id}/avatar', [MessageController::class, 'updateGroupAvatar']);
Route::post('messages/chat/{mesg_group_id}/avatar/remove', [MessageController::class, 'removeGroupAvatar']);
Route::post('messages/send', [MessageController::class, 'send']);
Route::post('messages/compose', [MessageController::class, 'compose']);
Route::get('messages/{mes_id}/image', [MessageController::class, 'image'])->name('messages.image');
Route::patch('messages/{mes_id}', [MessageController::class, 'update']);
Route::post('messages/{mes_id}/unsend', [MessageController::class, 'unsend']);
// ------------------------------------------------------------------------------------------------------------------------------------ //

// ------------------------------------------------------------------------------------------------------------------------------------ //
// MANAGEMENT
Route::middleware('role:SUPERADMIN,ADMIN,STAFF')->group(function () {
    // - Addresses
    Route::get('admin/management/addresses/active', [ManagementController::class, 'addresses_active']);
    Route::get('admin/management/addresses/deleted', [ManagementController::class, 'addresses_deleted']);
    Route::post('admin/management/addresses/add', [ManagementController::class, 'addresses_add']);
    Route::post('admin/management/addresses/update/{add_id}', [ManagementController::class, 'addresses_update']);
    Route::post('admin/management/addresses/delete/{add_id}', [ManagementController::class, 'addresses_delete']);
    Route::post('admin/management/addresses/restore/{add_id}', [ManagementController::class, 'addresses_restore']);
    // - Branches
    Route::get('admin/management/branches/active', [ManagementController::class, 'branches_active']);
    Route::get('admin/management/branches/deleted', [ManagementController::class, 'branches_deleted']);
    Route::post('admin/management/branches/add', [ManagementController::class, 'branches_add']);
    Route::post('admin/management/branches/update/{branch_id}', [ManagementController::class, 'branches_update']);
    Route::post('admin/management/branches/delete/{branch_id}', [ManagementController::class, 'branches_delete']);
    Route::post('admin/management/branches/restore/{branch_id}', [ManagementController::class, 'branches_restore']);
});
Route::middleware('role:SUPERADMIN,ADMIN')->group(function () {
    // - Logins
    Route::get('admin/histories/logins', [ManagementController::class, 'login_histories']);
    // - Users
    Route::get('admin/histories/users', [ManagementController::class, 'user_histories']);
});
// ------------------------------------------------------------------------------------------------------------------------------------ //

// ------------------------------------------------------------------------------------------------------------------------------------ //
// PROFILING
Route::middleware('role:SUPERADMIN,ADMIN,STAFF')->group(function () {
    // - Users
    Route::get('admin/profiling/users/active', [ProfilingController::class, 'users_active']);
    Route::get('admin/profiling/users/deleted', [ProfilingController::class, 'users_deleted']);
    Route::post('admin/profiling/users/add', [ProfilingController::class, 'users_add']);
    Route::post('admin/profiling/users/import', [ProfilingController::class, 'users_import']);
    Route::post('admin/profiling/users/update/user/{usr_id}', [ProfilingController::class, 'users_update_user']);
    Route::post('admin/profiling/users/reset/password/{usr_id}', [ProfilingController::class, 'users_reset_password']);
    Route::post('admin/profiling/users/delete/{usr_id}', [ProfilingController::class, 'users_delete']);
    Route::post('admin/profiling/users/restore/{usr_id}', [ProfilingController::class, 'users_restore']);
});
// ------------------------------------------------------------------------------------------------------------------------------------ //

// ------------------------------------------------------------------------------------------------------------------------------------ //
// LOCATION
Route::get('/locations/{region}/provinces', [LocationController::class, 'provinces']);
Route::get('/locations/{province}/municipalities', [LocationController::class, 'municipalities']);
Route::get('/locations/{muni}/barangays', [LocationController::class, 'barangays']);
// ------------------------------------------------------------------------------------------------------------------------------------ //

// ------------------------------------------------------------------------------------------------------------------------------------ //
// LARAVEL COMMANDS //
Route::get('/laravel/clear-all', function () {
    $commands = [
        'cache:clear',
        'view:clear',
        'route:clear',
        'config:clear',
        'config:cache',
    ];

    foreach ($commands as $command) {
        Artisan::call($command);
    }

    return response()->json(['message' => 'All caches and configurations cleared successfully!']);
});
// -----------------------------------------------------ADMIN SIDE--------------------------------------------------------------------- //
