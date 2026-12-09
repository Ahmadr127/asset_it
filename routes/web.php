<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AssetAssignmentController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetStorageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceTypeController;
use App\Http\Controllers\DirectoryUserController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\HandoverController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\MaintenancePlanController;
use App\Http\Controllers\MaintenanceTemplateController;
use App\Http\Controllers\OrganizationTypeController;
use App\Http\Controllers\OrganizationUnitController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RepairController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/login');
});

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected routes
Route::middleware(['auth', 'active', 'password.changed'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // ===== Pengguna & Akses =====
    Route::middleware('permission:manage_users')->group(function () {
        Route::get('users', fn () => redirect()->route('directory-users.index'));
        Route::get('users/{user}', fn () => redirect()->route('directory-users.index'));
        Route::resource('users', UserController::class)->except(['index', 'show']);
    });

    Route::middleware('permission:view_activity_logs')->group(function () {
        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('activity-logs/{activityLog}', [ActivityLogController::class, 'show'])->name('activity-logs.show');
        Route::get('activity-logs/subject/{type}/{id}', [ActivityLogController::class, 'forSubject'])->name('activity-logs.subject');
    });

    Route::middleware('permission:manage_roles')->group(function () {
        Route::post('roles/{role}/permissions/{permission}/toggle', [RoleController::class, 'togglePermission'])
            ->name('roles.permissions.toggle');
        Route::put('roles/permissions/sync', [RoleController::class, 'syncPermissions'])
            ->name('roles.permissions.sync');
        Route::resource('roles', RoleController::class);
    });

    Route::middleware('permission:manage_organization_types')->group(function () {
        Route::resource('organization-types', OrganizationTypeController::class);
    });

    Route::middleware('permission:manage_organization_units')->group(function () {
        Route::post('organization-units/sync', [OrganizationUnitController::class, 'sync'])->name('organization-units.sync');
        Route::get('organization-units', [OrganizationUnitController::class, 'index'])->name('organization-units.index');
        Route::get('organization-units/{organization_unit}', [OrganizationUnitController::class, 'show'])->name('organization-units.show');
        Route::post('organization-units/{organization_unit}/members', [OrganizationUnitController::class, 'addMember'])
            ->name('organization-units.add-member');
        Route::delete('organization-units/{organization_unit}/members/{user}', [OrganizationUnitController::class, 'removeMember'])
            ->name('organization-units.removeMember');
        Route::patch('organization-units/{organization_unit}/head', [OrganizationUnitController::class, 'updateHead'])
            ->name('organization-units.update-head');
    });

    // ===== Master Data =====
    Route::middleware('permission:master.view')->group(function () {
        Route::get('locations', [LocationController::class, 'index'])->name('locations.index');
        Route::get('directory-users', [DirectoryUserController::class, 'index'])->name('directory-users.index');
        Route::get('device-types', [DeviceTypeController::class, 'index'])->name('device-types.index');
    });

    Route::middleware('permission:master.manage')->group(function () {
        // Rute statis harus didaftarkan sebelum rute dinamis.
        Route::post('locations/sync', [LocationController::class, 'sync'])->name('locations.sync');
        Route::get('locations/create', [LocationController::class, 'create'])->name('locations.create');
        Route::post('locations', [LocationController::class, 'store'])->name('locations.store');
        Route::get('locations/{location}/edit', [LocationController::class, 'edit'])->name('locations.edit');
        Route::put('locations/{location}', [LocationController::class, 'update'])->name('locations.update');
        Route::delete('locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');

        Route::get('directory-users/create', [DirectoryUserController::class, 'create'])->name('directory-users.create');
        Route::post('directory-users', [DirectoryUserController::class, 'store'])->name('directory-users.store');
        Route::post('directory-users/sync', [DirectoryUserController::class, 'sync'])->name('directory-users.sync');
        Route::get('directory-users/{directory_user}/edit', [DirectoryUserController::class, 'edit'])->name('directory-users.edit');
        Route::put('directory-users/{directory_user}', [DirectoryUserController::class, 'update'])->name('directory-users.update');
        Route::delete('directory-users/{directory_user}', [DirectoryUserController::class, 'destroy'])->name('directory-users.destroy');

        Route::get('device-types/create', [DeviceTypeController::class, 'create'])->name('device-types.create');
        Route::post('device-types', [DeviceTypeController::class, 'store'])->name('device-types.store');
        Route::get('device-types/{device_type}/edit', [DeviceTypeController::class, 'edit'])->name('device-types.edit');
        Route::put('device-types/{device_type}', [DeviceTypeController::class, 'update'])->name('device-types.update');
        Route::delete('device-types/{device_type}', [DeviceTypeController::class, 'destroy'])->name('device-types.destroy');
    });

    Route::middleware('permission:master.view')->group(function () {
        Route::get('directory-users/{directory_user}', [DirectoryUserController::class, 'show'])->name('directory-users.show');
    });

    // ===== Aset =====
    Route::middleware('permission:asset.view')->group(function () {
        Route::get('assets', [AssetController::class, 'index'])->name('assets.index');
        // Buka aset master API yang profil PM-nya belum ada (membuat profil lalu redirect).
        Route::get('assets/external/{external}', [AssetController::class, 'showExternal'])
            ->whereNumber('external')
            ->name('assets.external');
    });

    Route::middleware('permission:asset.detail')->group(function () {
        Route::get('assets/{asset}', [AssetController::class, 'show'])->name('assets.show')->whereNumber('asset');
        Route::get('assets/{asset}/print', [AssetController::class, 'print'])->name('assets.print')->whereNumber('asset');
    });

    Route::middleware('permission:asset.mine')->group(function () {
        Route::get('assets/mine', [AssetController::class, 'index'])->name('assets.mine');
    });

    Route::middleware('permission:asset.export')->group(function () {
        Route::get('assets/export.csv', [AssetController::class, 'export'])->name('assets.export');
    });

    Route::middleware('permission:asset.create')->group(function () {
        Route::get('assets/create', [AssetController::class, 'create'])->name('assets.create');
        Route::post('assets', [AssetController::class, 'store'])->name('assets.store');
    });

    Route::middleware('permission:asset.view')->group(function () {
        // Riwayat serah terima aset (dibaca dari API assets_rs).
        Route::get('assets/{asset}/handovers', [HandoverController::class, 'index'])->name('assets.handovers.index');

        // Unduh lampiran serah terima (proxy token, hanya butuh izin lihat).
        Route::get('handovers/{handover}/attachment', [HandoverController::class, 'attachment'])
            ->whereNumber('handover')
            ->name('handovers.attachment');
    });

    Route::middleware('permission:asset.update')->group(function () {
        Route::get('assets/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
        Route::put('assets/{asset}', [AssetController::class, 'update'])->name('assets.update');

        // Serah terima aset (data resmi di API assets_rs).
        Route::get('assets/{asset}/handovers/create', [HandoverController::class, 'create'])->name('assets.handovers.create');
        Route::post('assets/{asset}/handovers', [HandoverController::class, 'store'])->name('assets.handovers.store');

        Route::post('assets/{asset}/assignments', [AssetAssignmentController::class, 'store'])->name('assets.assignments.store');
        Route::post('assets/{asset}/assignments/{assignment}/release', [AssetAssignmentController::class, 'release'])->name('assets.assignments.release');

        Route::post('assets/{asset}/storage', [AssetStorageController::class, 'store'])->name('assets.storage.store');
        Route::put('assets/{asset}/storage/{storage}', [AssetStorageController::class, 'update'])->name('assets.storage.update');
        Route::delete('assets/{asset}/storage/{storage}', [AssetStorageController::class, 'destroy'])->name('assets.storage.destroy');
    });

    Route::middleware('permission:asset.delete')->group(function () {
        Route::delete('assets/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');
    });

    // ===== Maintenance =====
    Route::middleware('permission:maintenance.view')->group(function () {
        Route::get('maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    });

    Route::middleware('permission:maintenance.create')->group(function () {
        Route::get('maintenance/create', [MaintenanceController::class, 'create'])->name('maintenance.create');
        Route::post('maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
    });

    Route::middleware('permission:maintenance.view')->group(function () {
        Route::get('maintenance/{maintenance}', [MaintenanceController::class, 'show'])->name('maintenance.show');
        Route::get('maintenance/{maintenance}/print', [MaintenanceController::class, 'print'])->name('maintenance.print');
    });

    Route::middleware('permission:maintenance.update')->group(function () {
        Route::get('maintenance/{maintenance}/edit', [MaintenanceController::class, 'edit'])->name('maintenance.edit');
        Route::put('maintenance/{maintenance}', [MaintenanceController::class, 'update'])->name('maintenance.update');
        Route::post('maintenance/{maintenance}/complete', [MaintenanceController::class, 'complete'])->name('maintenance.complete');
        Route::post('maintenance/{maintenance}/attachments', [MaintenanceController::class, 'upload'])->name('maintenance.attachments.upload');
        Route::delete('maintenance/{maintenance}/attachments/{attachment}', [MaintenanceController::class, 'destroyAttachment'])->name('maintenance.attachments.destroy');
    });

    Route::middleware('permission:maintenance.delete')->group(function () {
        Route::delete('maintenance/{maintenance}', [MaintenanceController::class, 'destroy'])->name('maintenance.destroy');
    });

    Route::middleware('permission:maintenance.approve')->group(function () {
        Route::post('maintenance/{maintenance}/approve', [MaintenanceController::class, 'approve'])->name('maintenance.approve');
    });

    // ===== Template Maintenance (admin) =====
    Route::middleware('permission:maintenance_template.manage')->group(function () {
        Route::get('maintenance-templates', [MaintenanceTemplateController::class, 'index'])->name('maintenance-templates.index');
        Route::post('maintenance-templates/groups', [MaintenanceTemplateController::class, 'storeGroup'])->name('maintenance-templates.groups.store');
        Route::put('maintenance-templates/groups/{group}', [MaintenanceTemplateController::class, 'updateGroup'])->name('maintenance-templates.groups.update');
        Route::delete('maintenance-templates/groups/{group}', [MaintenanceTemplateController::class, 'destroyGroup'])->name('maintenance-templates.groups.destroy');
        Route::post('maintenance-templates/groups/{group}/fields', [MaintenanceTemplateController::class, 'storeField'])->name('maintenance-templates.fields.store');
        Route::put('maintenance-templates/fields/{field}', [MaintenanceTemplateController::class, 'updateField'])->name('maintenance-templates.fields.update');
        Route::delete('maintenance-templates/fields/{field}', [MaintenanceTemplateController::class, 'destroyField'])->name('maintenance-templates.fields.destroy');

        Route::post('maintenance-templates/checklists', [MaintenanceTemplateController::class, 'storeChecklist'])->name('maintenance-templates.checklists.store');
        Route::put('maintenance-templates/checklists/{checklist}', [MaintenanceTemplateController::class, 'updateChecklist'])->name('maintenance-templates.checklists.update');
        Route::delete('maintenance-templates/checklists/{checklist}', [MaintenanceTemplateController::class, 'destroyChecklist'])->name('maintenance-templates.checklists.destroy');

        Route::post('maintenance-templates/thresholds', [MaintenanceTemplateController::class, 'storeThreshold'])->name('maintenance-templates.thresholds.store');
        Route::put('maintenance-templates/thresholds/{threshold}', [MaintenanceTemplateController::class, 'updateThreshold'])->name('maintenance-templates.thresholds.update');
        Route::delete('maintenance-templates/thresholds/{threshold}', [MaintenanceTemplateController::class, 'destroyThreshold'])->name('maintenance-templates.thresholds.destroy');
    });

    // ===== Plan (rencana) Maintenance =====
    Route::middleware('permission:plan.view')->group(function () {
        Route::get('plans', [MaintenancePlanController::class, 'index'])->name('plans.index');
    });

    Route::middleware('permission:plan.target')->group(function () {
        Route::put('plans/target', [MaintenancePlanController::class, 'updateTarget'])->name('plans.target.update');
    });

    Route::middleware('permission:plan.manage')->group(function () {
        Route::put('plans/{plan}', [MaintenancePlanController::class, 'update'])->name('plans.update')->whereNumber('plan');
        Route::delete('plans/{plan}', [MaintenancePlanController::class, 'destroy'])->name('plans.destroy')->whereNumber('plan');
    });

    Route::middleware('permission:plan.cancel')->group(function () {
        Route::post('plans/{plan}/cancel', [MaintenancePlanController::class, 'cancelPlan'])->name('plans.cancel')->whereNumber('plan');
    });

    Route::middleware('permission:plan.assign')->group(function () {
        Route::post('assets/{asset}/plan', [MaintenancePlanController::class, 'assign'])->name('assets.plan.assign');
        Route::post('assets/external/{external}/plan', [MaintenancePlanController::class, 'assignExternal'])->name('assets.external.plan.assign');
    });

    Route::middleware('permission:plan.cancel')->group(function () {
        Route::post('assets/{asset}/plan/cancel', [MaintenancePlanController::class, 'cancel'])->name('assets.plan.cancel');
        Route::post('assets/external/{external}/plan/cancel', [MaintenancePlanController::class, 'cancelExternal'])->name('assets.external.plan.cancel');
    });
    Route::middleware('permission:followup.view')->group(function () {
        Route::get('follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index');
        Route::get('follow-ups/{followUp}', [FollowUpController::class, 'show'])->name('follow-ups.show');
    });

    Route::middleware('permission:followup.manage')->group(function () {
        Route::post('follow-ups', [FollowUpController::class, 'store'])->name('follow-ups.store');
        Route::put('follow-ups/{followUp}', [FollowUpController::class, 'update'])->name('follow-ups.update');
        Route::delete('follow-ups/{followUp}', [FollowUpController::class, 'destroy'])->name('follow-ups.destroy');
    });

    // ===== Perbaikan =====
    Route::middleware('permission:repair.view')->group(function () {
        Route::get('repairs', [RepairController::class, 'index'])->name('repairs.index');
    });

    Route::middleware('permission:repair.manage')->group(function () {
        Route::post('repairs', [RepairController::class, 'store'])->name('repairs.store');
        Route::delete('repairs/{repair}', [RepairController::class, 'destroy'])->name('repairs.destroy');
    });

    // ===== Pengaturan Sistem =====
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
