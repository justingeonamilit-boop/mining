<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CompanySubscriptionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\UserProfileController;
use App\Models\Organization;
use App\Models\Worker;
use App\Support\PlatformRoutes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return PlatformRoutes::homeRedirectFor(Auth::user());
    }

    return redirect()->route('super-admin.dashboard');
});

Route::get('/csrf-token', function () {
    return response()->json([
        'token' => csrf_token(),
    ]);
})->middleware('web')->name('csrf.token');

Route::get('/subscribe', function () {
    return view('vue-app');
})->name('companies.subscribe');

Route::get('/subscribe/plans', [CompanySubscriptionController::class, 'plans'])
    ->name('companies.subscribe.plans');

Route::post('/subscribe', [CompanySubscriptionController::class, 'store'])
    ->name('companies.subscribe.store');

// Main dashboard route that redirects based on user role
Route::get('/dashboard', function () {
    return PlatformRoutes::homeRedirectFor(auth()->user());
})->middleware(['auth', 'verified'])->name('dashboard');

// Legacy Jul'z routes redirect to organization-scoped URLs.
Route::get('/user/dashboard', function () {
    return redirect()->route('organizations.system', PlatformRoutes::defaultOrganizationSlug());
})->name('user.dashboard');

Route::get('/user/compliance', function () {
    return redirect()->route('organizations.system', PlatformRoutes::defaultOrganizationSlug());
})->name('user.compliance');

Route::get('/admin/dashboard', function () {
    return redirect()->route('organizations.admin', PlatformRoutes::defaultOrganizationSlug());
})->name('admin.dashboard');

Route::get('/organizations/{organization:slug}', function (Organization $organization) {
    abort_unless($organization->status === 'active', 404);

    return view('vue-app', ['tenantOrganization' => $organization]);
})->name('organizations.system');

Route::get('/organizations/{organization:slug}/admin', function (Organization $organization) {
    abort_unless($organization->status === 'active', 404);

    if (Auth::check() && Auth::user()->role === 'super_admin') {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('organizations.admin', $organization);
    } elseif (Auth::check() && (Auth::user()->role !== 'admin' || Auth::user()->organization_id !== $organization->id)) {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('organizations.admin', $organization);
    }

    return view('vue-app', ['tenantOrganization' => $organization]);
})->name('organizations.admin');

Route::get('/super-admin/dashboard', function () {
    if (Auth::check() && (Auth::user()->role !== 'super_admin' || Auth::user()->employee_id !== 'SUBADMIN')) {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('super-admin.dashboard');
    }

    return view('vue-app');
})->name('super-admin.dashboard');

Route::get('/company/dashboard', function () {
    return view('vue-app');
})->name('company.dashboard');

Route::get('/company/{organization:slug}/dashboard', function (Organization $organization) {
    abort_unless($organization->is_company && $organization->status === 'active', 404);

    if (Auth::check() && (Auth::user()->role !== 'admin' || Auth::user()->organization_id !== $organization->id)) {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('companies.dashboard', $organization);
    }

    return view('vue-app', ['tenantOrganization' => $organization]);
})->name('companies.dashboard');

Route::middleware(['auth', 'role:admin'])->get('/company/workspace/overview', [SuperAdminController::class, 'companyWorkspace'])
    ->name('companies.workspace.overview');
Route::middleware(['auth', 'role:admin'])->prefix('/company/workspace/contractors')->name('companies.workspace.contractors.')->controller(SuperAdminController::class)->group(function (): void {
    Route::get('/', 'companyWorkspace')->name('index');
    Route::post('/', 'storeContractor')->name('store');
    Route::put('/{contractor}', 'updateContractor')->name('update');
    Route::delete('/{contractor}', 'destroyContractor')->name('destroy');
});

Route::get('/subscription-admin/dashboard', fn () => redirect()->route('super-admin.dashboard'))
    ->name('subscription-admin.dashboard');

Route::prefix('super-admin')
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.')
    ->controller(SuperAdminController::class)
    ->group(function () {
        Route::get('/overview', 'overview')->name('overview');
        Route::get('/contractors', 'companyWorkspace')->name('contractors.index');
        Route::post('/contractors', 'storeContractor')->name('contractors.store');
        Route::put('/contractors/{contractor}', 'updateContractor')->name('contractors.update');
        Route::delete('/contractors/{contractor}', 'destroyContractor')->name('contractors.destroy');
        Route::get('/workers', 'workers')->name('workers');
        Route::get('/organizational-chart', 'organizationalChart')->name('organizational-chart');
        Route::post('/organizations', 'storeOrganization')->name('organizations.store');
        Route::post('/organizations/{organization}/enter', 'enterOrganization')->name('organizations.enter');
        Route::post('/organizations/exit', 'exitOrganization')->name('organizations.exit');
        Route::put('/organizations/{organization}', 'updateOrganization')->name('organizations.update');
        Route::delete('/organizations/{organization}', 'destroyOrganization')->name('organizations.destroy');
        Route::delete('/activity', 'clearSystemActivity')->name('activity.clear');
        Route::put('/settings', 'updateSettings')->name('settings.update');
        Route::get('/subscription-plans', 'subscriptionPlans')->name('subscription-plans');
        Route::post('/subscription-plans', 'storeSubscriptionPlan')->name('subscription-plans.store');
        Route::put('/subscription-plans/{subscriptionPlan}', 'updateSubscriptionPlan')->name('subscription-plans.update');
        Route::delete('/subscription-plans/{subscriptionPlan}', 'destroySubscriptionPlan')->name('subscription-plans.destroy');
    });

Route::get('/super-admin/user-dashboard', [SuperAdminController::class, 'userDashboard'])
    ->middleware(['auth'])
    ->name('super-admin.user-dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/user/employee-profile', [UserProfileController::class, 'show'])->name('user.employee-profile');
});

// QR Code routes - public access for scanning
Route::get('/scan/{employeeId}', function ($employeeId) {
    return redirect(
        route('organizations.system', PlatformRoutes::defaultOrganizationSlug())
        .'?employee_id='.strtoupper(trim($employeeId)).'&action=scan'
    );
})->name('qr.scan');

Route::get('/organizations/{organization:slug}/scan/{employeeId}', function (Organization $organization, $employeeId) {
    abort_unless($organization->status === 'active', 404);

    return redirect(route('organizations.system', $organization).'?employee_id='.strtoupper(trim($employeeId)).'&action=scan');
})->name('organizations.qr.scan');

Route::post('/attendance/scan', [AttendanceController::class, 'scan'])->name('attendance.scan');

// QR Code scanning page
Route::get('/qr-scanner', function () {
    return view('vue-app');
})->name('qr.scanner');

// QR Code image generation
Route::get('/qr/generate/{employeeId}', function ($employeeId) {
    $employeeId = strtoupper(trim($employeeId));

    $worker = Worker::where('employee_id', $employeeId)->first();

    if (! $worker) {
        // Return a placeholder QR code if worker not found
        $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data='.urlencode($employeeId);

        return redirect($qrApiUrl);
    }

    // Generate QR code URL that will redirect to check-in/out
    $qrUrl = url('/scan/'.$employeeId);

    // Use a simple QR code API to generate the image
    $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data='.urlencode($qrUrl);

    return redirect($qrApiUrl);
})->name('qr.generate');

// Super Admin QR Code image generation
Route::get('/super-admin/qr/generate/{employeeId}', function ($employeeId) {
    $employeeId = strtoupper(trim($employeeId));

    $worker = Worker::where('employee_id', $employeeId)->first();

    if (! $worker) {
        // Return a placeholder QR code if worker not found
        $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data='.urlencode($employeeId);

        return redirect($qrApiUrl);
    }

    // Generate QR code URL that will redirect to Super Admin check-in/out
    $qrUrl = url('/super-admin/user-dashboard?employee_id='.$employeeId.'&action=scan');

    // Use a simple QR code API to generate the image
    $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data='.urlencode($qrUrl);

    return redirect($qrApiUrl);
})->name('super-admin.qr.generate');

// Super Admin QR Code image generation
Route::get('/super-admin/qr/generate/{employeeId}', function ($employeeId) {
    $employeeId = strtoupper(trim($employeeId));

    $worker = Worker::where('employee_id', $employeeId)->first();

    if (! $worker) {
        // Return a placeholder QR code if worker not found
        $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data='.urlencode($employeeId);

        return redirect($qrApiUrl);
    }

    // Generate QR code URL that will redirect to Super Admin check-in/out
    $qrUrl = url('/super-admin/user-dashboard?employee_id='.$employeeId.'&action=scan');

    // Use a simple QR code API to generate the image
    $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data='.urlencode($qrUrl);

    return redirect($qrApiUrl);
})->name('super-admin.qr.generate');

require __DIR__.'/auth.php';
