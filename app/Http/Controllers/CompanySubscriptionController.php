<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompanySubscriptionRequest;
use App\Models\Organization;
use App\Models\SubscriptionPlan;
use App\Models\SystemActivity;
use App\OrganizationSystemProvisioner;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CompanySubscriptionController extends Controller
{
    public function __construct(private readonly OrganizationSystemProvisioner $organizationSystemProvisioner) {}

    public function plans(): JsonResponse
    {
        return response()->json([
            'plans' => SubscriptionPlan::query()
                ->where('is_active', true)
                ->orderBy('price')
                ->get(['id', 'name', 'billing_interval', 'price', 'user_limit', 'description']),
        ]);
    }

    public function store(StoreCompanySubscriptionRequest $request): JsonResponse
    {
        $existingOrganization = Organization::query()
            ->where('name', $request->string('name')->toString())
            ->first();

        if ($existingOrganization) {
            return $this->renewSubscription($existingOrganization, $request);
        }

        [$organization, $credentials] = DB::transaction(function () use ($request): array {
            $organization = Organization::query()->create([
                'name' => $request->string('name')->toString(),
                'slug' => $this->uniqueSlug($request->string('name')->toString()),
                'is_company' => true,
                'contact_email' => $request->string('contact_email')->toString(),
                'status' => 'active',
                'subscription_plan_id' => $request->integer('subscription_plan_id'),
                'subscription_status' => 'trial',
                'payment_status' => 'pending',
                'payment_method' => $request->string('payment_method')->toString(),
                'subscription_renews_at' => now()->addMonth(),
            ]);

            return [$organization, $this->organizationSystemProvisioner->provision($organization)];
        });

        $plan = SubscriptionPlan::query()->find($request->integer('subscription_plan_id'));
        $this->recordActivity('Subscription created', $organization, [
            'name' => $organization->name,
            'plan' => $plan?->name,
        ]);

        return response()->json([
            'message' => 'Subscription created. Use the administrator credentials to sign in.',
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'system_url' => route('organizations.system', $organization),
                'admin_url' => route('organizations.admin', $organization),
                'subscription_status' => $organization->subscription_status,
                'payment_status' => $organization->payment_status,
            ],
            'administrator' => $credentials,
        ], 201);
    }

    private function renewSubscription(Organization $organization, StoreCompanySubscriptionRequest $request): JsonResponse
    {
        $plan = SubscriptionPlan::query()->find($request->integer('subscription_plan_id'));

        $organization->update([
            'subscription_plan_id' => $request->integer('subscription_plan_id'),
            'subscription_status' => 'active',
            'payment_status' => 'paid',
            'payment_method' => $request->string('payment_method')->toString(),
            'subscription_renews_at' => now()->addMonth(),
        ]);

        $this->recordActivity('Subscription renewed', $organization, [
            'name' => $organization->name,
            'plan' => $plan?->name,
            'payment_method' => $request->string('payment_method')->toString(),
        ]);

        return response()->json([
            'message' => 'Subscription renewed successfully.',
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'system_url' => route('organizations.system', $organization),
                'admin_url' => route('organizations.admin', $organization),
                'subscription_status' => $organization->subscription_status,
                'payment_status' => $organization->payment_status,
            ],
            'is_renewal' => true,
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name) ?: 'company';
        $slug = $baseSlug;
        $suffix = 2;

        while (Organization::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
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
