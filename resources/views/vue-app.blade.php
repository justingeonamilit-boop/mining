@php
    $tenantOrganization = $tenantOrganization ?? null;
    $isSuperAdminUserDashboard = request()->is('super-admin/user-dashboard');
    $viteManifest = $isSuperAdminUserDashboard
        ? (json_decode(file_get_contents(public_path('build/manifest.json')), true) ?? [])
        : [];
    $appEntry = $viteManifest['resources/js/app.js'] ?? null;
    $appStyles = $viteManifest['resources/css/app.css'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($isSuperAdminUserDashboard)
        <title>Super Admin - User Dashboard</title>
    @else
        <title>{{ request()->is('subscribe') ? 'Company Subscription' : (request()->is('company/*') ? 'QR Attendance Management - Company' : (request()->is('super-admin/*') ? 'QR Attendance Management - Super Admin' : ($tenantOrganization?->name ? $tenantOrganization->name.' - '.(request()->is('*/admin') ? 'Admin Panel' : 'Compliance & Attendance System') : (request()->is('admin/*') ? "Jul'z Gold Ore Mining - Admin Panel" : "Jul'z Gold Ore Mining - Compliance & Attendance System")))) }}</title>
    @endif
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="shortcut icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/user.css') }}">
    @if (request()->is('admin/*') || request()->is('organizations/*/admin'))
        <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @endif
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    @if ($isSuperAdminUserDashboard)
        @if ($appStyles)
            <link rel="stylesheet" href="{{ asset('build/'.$appStyles['file']) }}">
        @endif
        @foreach (($appEntry['css'] ?? []) as $stylesheet)
            <link rel="stylesheet" href="{{ asset('build/'.$stylesheet) }}">
        @endforeach
        @if ($appEntry)
            <script type="module" src="{{ asset('build/'.$appEntry['file']) }}"></script>
        @endif
    @else
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body>
    <div id="app"></div>
    @php
        $laravelUser = auth()->check() ? (function () {
            $activeOrganizationId = session('super_admin_active_organization_id');
            $activeOrganization = $activeOrganizationId
                ? \App\Models\Organization::query()->find($activeOrganizationId)
                : null;
            $user = auth()->user()->loadMissing(['organization', 'worker']);
            $worker = $user->worker;

            return [
                'id' => $user->id,
                'name' => $user->name,
                'employee_id' => $user->employee_id,
                'role' => $user->role,
                'organization_name' => $activeOrganization?->name ?? $user->organization?->name,
                'organization_slug' => $activeOrganization?->slug ?? $user->organization?->slug,
                'email' => $user->email,
                'birthdate' => $worker?->birthdate?->format('Y-m-d'),
                'department' => $worker?->department,
                'location' => $worker?->location,
                'status' => $worker?->status,
                'base_salary' => $worker?->base_salary,
                'deductions' => $worker?->deductions,
                'created_at' => $user->created_at?->format('M d, Y, g:i A'),
                'updated_at' => $worker?->updated_at?->format('M d, Y, g:i A'),
                'email_verified_at' => $user->email_verified_at?->format('M d, Y, g:i A'),
            ];
        })() : null;
    @endphp
    <script>
        window.laravelUser = @json($laravelUser);
        window.tenantOrganization = @json($tenantOrganization ? ['name' => $tenantOrganization->name, 'slug' => $tenantOrganization->slug] : null);
        window.superAdminCompanyAccess = @json(auth()->user()?->role === 'super_admin' && session()->has('super_admin_active_organization_id'));
    </script>
</body>
</html>
