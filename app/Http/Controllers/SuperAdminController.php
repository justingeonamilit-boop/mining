<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContractorRequest;
use App\Http\Requests\StoreOrganizationRequest;
use App\Http\Requests\StoreSubscriptionPlanRequest;
use App\Http\Requests\UpdateSystemSettingsRequest;
use App\Models\AttendanceLog;
use App\Models\Organization;
use App\Models\PayrollSetting;
use App\Models\SubscriptionPlan;
use App\Models\SystemActivity;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Worker;
use App\OrganizationSystemProvisioner;
use App\Support\PlatformRoutes;
use App\Support\TenantAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SuperAdminController extends Controller
{
    public function __construct(private readonly OrganizationSystemProvisioner $organizationSystemProvisioner) {}

    public function overview(Request $request): JsonResponse
    {
        $defaultOrganizationSlug = PlatformRoutes::defaultOrganizationSlug();
        $defaultOrganizationId = Organization::query()->where('slug', $defaultOrganizationSlug)->value('id');
        $isContractorOverview = $request->query('scope') === 'contractors';

        $organizations = Organization::query()
            ->when(
                $isContractorOverview,
                fn ($query) => $query->where('parent_company_id', $defaultOrganizationId),
                fn ($query) => $query->where(function ($query) use ($defaultOrganizationSlug): void {
                    $query->where('is_company', true)
                        ->orWhere('slug', $defaultOrganizationSlug);
                }),
            )
            ->withCount('users')
            ->latest()
            ->get()
            ->map(fn (Organization $organization): array => [
                ...$organization->toArray(),
                'system_url' => $organization->slug === $defaultOrganizationSlug
                    ? url('/company/dashboard')
                    : ($organization->is_company
                        ? route('companies.dashboard', $organization)
                        : route('organizations.system', $organization)),
                'admin_url' => route('organizations.admin', $organization),
            ]);

        return response()->json([
            'stats' => [
                'organizations' => $organizations->count(),
                'active_organizations' => $organizations->where('status', 'active')->count(),
                'past_due' => $organizations->where('subscription_status', 'past_due')->count(),
                'platform_users' => $organizations->sum('users_count'),
            ],
            'organizations' => $organizations,
            'activities' => SystemActivity::query()->with('user:id,name')->latest()->limit(10)->get(),
            'settings' => SystemSetting::query()->pluck('value', 'key'),
        ]);
    }

    public function workers(): JsonResponse
    {
        $workers = Worker::query()
            ->where('organization_id', 1) // Only Super Admin organization workers
            ->with(['organization:id,name,slug', 'user:id,name,email,role'])
            ->latest()
            ->get()
            ->map(fn (Worker $worker): array => [
                'id' => $worker->id,
                'employee_id' => $worker->employee_id,
                'name' => $worker->name,
                'department' => $worker->department,
                'position' => $worker->position,
                'title' => $worker->title,
                'location' => $worker->location,
                'status' => $worker->status,
                'organization' => [
                    'id' => $worker->organization->id,
                    'name' => $worker->organization->name,
                    'slug' => $worker->organization->slug,
                ],
                'user' => $worker->user ? [
                    'id' => $worker->user->id,
                    'name' => $worker->user->name,
                    'email' => $worker->user->email,
                    'role' => $worker->user->role,
                ] : null,
            ]);

        return response()->json([
            'workers' => $workers,
            'stats' => [
                'total' => $workers->count(),
                'active' => $workers->where('status', 'active')->count(),
                'with_accounts' => $workers->whereNotNull('user')->count(),
            ],
        ]);
    }

    public function organizationalChart(): JsonResponse
    {
        $workers = Worker::query()
            ->where('organization_id', 1)
            ->where('status', 'active')
            ->whereNotNull('position')
            ->orderBy('title')
            ->orderBy('name')
            ->get(['id', 'employee_id', 'name', 'department', 'position', 'title']);

        // Group by position for hierarchical display
        $hierarchy = $workers->groupBy('position')->map(function ($group) {
            return $group->map(fn ($worker) => [
                'id' => $worker->id,
                'employee_id' => $worker->employee_id,
                'name' => $worker->name,
                'department' => $worker->department,
                'title' => $worker->title,
            ]);
        });

        return response()->json([
            'hierarchy' => $hierarchy,
            'positions' => $hierarchy->keys()->toArray(),
            'stats' => [
                'total' => $workers->count(),
                'by_position' => $hierarchy->map(fn ($group) => $group->count())->toArray(),
            ],
        ]);
    }

    public function userDashboard()
    {
        return view('vue-app');
    }

    public function companyWorkspace(Request $request): JsonResponse
    {
        $organization = $this->contractorOwnerFor($request);

        $organization->loadCount('users');
        $contractors = $organization->contractors()
            ->withCount('users')
            ->latest()
            ->get()
            ->map(fn (Organization $contractor): array => [
                ...$contractor->toArray(),
                'system_url' => route('organizations.system', $contractor),
                'admin_url' => route('organizations.admin', $contractor),
            ]);

        return response()->json([
            'organization' => $organization,
            'stats' => [
                'organizations' => 1,
                'active_organizations' => $organization->status === 'active' ? 1 : 0,
                'past_due' => $organization->subscription_status === 'past_due' ? 1 : 0,
                'platform_users' => $organization->users_count,
            ],
            'organizations' => $contractors,
            'activities' => [],
            'settings' => [],
        ]);
    }

    public function storeContractor(StoreContractorRequest $request): JsonResponse
    {
        $company = $this->contractorOwnerFor($request);

        [$contractor, $credentials] = DB::transaction(function () use ($request, $company): array {
            $contractor = Organization::query()->create([
                ...$request->validated(),
                'slug' => $this->uniqueSlug($request->string('name')->toString()),
                'is_company' => false,
                'parent_company_id' => $company->id,
                'subscription_status' => $request->validated('subscription_status', 'trial'),
                'payment_status' => $request->validated('payment_status', 'pending'),
                'subscription_renews_at' => $request->validated('subscription_renews_at'),
            ]);

            return [$contractor, $this->organizationSystemProvisioner->provision($contractor)];
        });

        return response()->json([
            'organization' => $contractor,
            'system_url' => route('organizations.system', $contractor),
            'admin_url' => route('organizations.admin', $contractor),
            'administrator' => $credentials,
        ], 201);
    }

    public function updateContractor(StoreContractorRequest $request, Organization $contractor): JsonResponse
    {
        $company = $this->contractorOwnerFor($request);
        abort_unless($contractor->parent_company_id === $company->id && ! $contractor->is_company, 404);

        $contractor->update($request->validated());

        return response()->json($contractor->fresh());
    }

    public function destroyContractor(Request $request, Organization $contractor): Response
    {
        $company = $this->contractorOwnerFor($request);
        abort_unless($contractor->parent_company_id === $company->id && ! $contractor->is_company, 404);

        DB::transaction(function () use ($contractor): void {
            AttendanceLog::query()->withoutGlobalScopes()->where('organization_id', $contractor->id)->delete();
            Worker::query()->withoutGlobalScopes()->where('organization_id', $contractor->id)->delete();
            PayrollSetting::query()->withoutGlobalScopes()->where('organization_id', $contractor->id)->delete();
            User::query()->where('organization_id', $contractor->id)->delete();
            $contractor->delete();
        });

        return response()->noContent();
    }

    public function storeOrganization(StoreOrganizationRequest $request): JsonResponse
    {
        [$organization, $credentials] = DB::transaction(function () use ($request): array {
            $organization = Organization::query()->create([
                ...$request->validated(),
                'slug' => $this->uniqueSlug($request->string('name')->toString()),
                'is_company' => true,
                'subscription_status' => $request->validated('subscription_status', 'trial'),
                'payment_status' => $request->validated('payment_status', 'pending'),
                'subscription_renews_at' => $request->validated('subscription_renews_at'),
            ]);

            return [$organization, $this->organizationSystemProvisioner->provision($organization)];
        });

        $this->recordActivity('Organization created', $organization, ['name' => $organization->name]);

        return response()->json([
            'organization' => $organization,
            'company_url' => route('companies.dashboard', $organization),
            'administrator' => $credentials,
        ], 201);
    }

    public function updateOrganization(StoreOrganizationRequest $request, Organization $organization): JsonResponse
    {
        $organization->update($request->validated());
        $this->recordActivity('Organization updated', $organization, ['name' => $organization->name]);

        return response()->json($organization->fresh());
    }

    public function destroyOrganization(Organization $organization): Response
    {
        DB::transaction(function () use ($organization): void {
            $organizationName = $organization->name;

            AttendanceLog::query()
                ->withoutGlobalScopes()
                ->where('organization_id', $organization->id)
                ->delete();

            Worker::query()
                ->withoutGlobalScopes()
                ->where('organization_id', $organization->id)
                ->delete();

            PayrollSetting::query()
                ->withoutGlobalScopes()
                ->where('organization_id', $organization->id)
                ->delete();

            User::query()
                ->where('organization_id', $organization->id)
                ->delete();

            $organization->delete();

            $this->recordActivity('Organization deleted', null, ['name' => $organizationName]);
        });

        return response()->noContent();
    }

    public function enterOrganization(Request $request, Organization $organization): RedirectResponse
    {
        $request->session()->put(TenantAccess::SUPER_ADMIN_ACTIVE_ORGANIZATION_KEY, $organization->id);

        $this->recordActivity('Super admin entered contractor', $organization, ['name' => $organization->name]);

        return redirect()->route('organizations.admin', $organization);
    }

    public function exitOrganization(Request $request): RedirectResponse
    {
        $request->session()->forget(TenantAccess::SUPER_ADMIN_ACTIVE_ORGANIZATION_KEY);

        return redirect()->route('super-admin.dashboard');
    }

    public function clearSystemActivity(): Response
    {
        SystemActivity::query()->delete();

        return response()->noContent();
    }

    public function updateSettings(UpdateSystemSettingsRequest $request): JsonResponse
    {
        foreach ($request->validated() as $key => $value) {
            SystemSetting::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        $this->recordActivity('Platform settings updated');

        return response()->json(SystemSetting::query()->pluck('value', 'key'));
    }

    public function subscriptionPlans(): JsonResponse
    {
        $plans = SubscriptionPlan::query()
            ->withCount('organizations')
            ->orderBy('price')
            ->get()
            ->map(fn ($plan) => [
                'id' => $plan->id,
                'name' => $plan->name,
                'billing_interval' => $plan->billing_interval,
                'price' => (float) $plan->price,
                'user_limit' => $plan->user_limit,
                'description' => $plan->description,
                'is_active' => (bool) $plan->is_active,
                'organizations_count' => $plan->organizations_count,
            ]);

        return response()->json([
            'plans' => $plans,
        ]);
    }

    public function storeSubscriptionPlan(StoreSubscriptionPlanRequest $request): JsonResponse
    {
        $plan = SubscriptionPlan::query()->create([
            'name' => $request->string('name'),
            'billing_interval' => $request->string('billing_interval'),
            'price' => $request->input('price'),
            'user_limit' => $request->input('user_limit'),
            'description' => $request->input('description'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->recordActivity('Subscription plan created', $plan, ['name' => $plan->name]);

        return response()->json($plan, 201);
    }

    public function updateSubscriptionPlan(StoreSubscriptionPlanRequest $request, SubscriptionPlan $plan): JsonResponse
    {
        $plan->update([
            'name' => $request->string('name'),
            'billing_interval' => $request->string('billing_interval'),
            'price' => $request->input('price'),
            'user_limit' => $request->input('user_limit'),
            'description' => $request->input('description'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $plan->refresh();

        $this->recordActivity('Subscription plan updated', $plan, ['name' => $plan->name]);

        return response()->json([
            'id' => $plan->id,
            'name' => $plan->name,
            'billing_interval' => $plan->billing_interval,
            'price' => (float) $plan->price,
            'user_limit' => $plan->user_limit,
            'description' => $plan->description,
            'is_active' => (bool) $plan->is_active,
            'organizations_count' => $plan->organizations_count,
        ]);
    }

    public function destroySubscriptionPlan(SubscriptionPlan $plan): Response
    {
        $planName = $plan->name;

        if ($plan->organizations_count > 0) {
            return response()->json(['message' => 'Cannot delete plan with active subscriptions'], 422);
        }

        $plan->delete();

        $this->recordActivity('Subscription plan deleted', null, ['name' => $planName]);

        return response()->noContent();
    }

    private function uniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name) ?: 'organization';
        $slug = $baseSlug;
        $suffix = 2;

        while (Organization::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function contractorOwnerFor(Request $request): Organization
    {
        $company = $request->user()->role === 'super_admin'
            ? Organization::query()->where('slug', PlatformRoutes::defaultOrganizationSlug())->first()
            : $request->user()->organization;

        abort_unless($company?->is_company, 403);

        return $company;
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function recordActivity(string $event, ?object $subject = null, array $properties = []): void
    {
        SystemActivity::query()->create([
            'user_id' => request()->user()?->id,
            'event' => $event,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->id,
            'properties' => $properties,
        ]);
    }
}
