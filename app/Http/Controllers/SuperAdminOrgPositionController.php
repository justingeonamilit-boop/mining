<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrgPositionRequest;
use App\Http\Requests\UpdateOrgPositionRequest;
use App\Models\OrgPosition;
use Illuminate\Http\JsonResponse;

class SuperAdminOrgPositionController extends Controller
{
    public function index(): JsonResponse
    {
        $positions = OrgPosition::with('children', 'workers')->orderBy('level')->get();

        return response()->json([
            'positions' => $positions,
        ]);
    }

    public function store(StoreOrgPositionRequest $request): JsonResponse
    {
        $position = OrgPosition::create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Position created successfully',
            'data' => $position,
        ], 201);
    }

    public function show(OrgPosition $position): JsonResponse
    {
        $position->load('children', 'workers', 'parent');

        return response()->json([
            'success' => true,
            'data' => $position,
        ]);
    }

    public function update(UpdateOrgPositionRequest $request, OrgPosition $position): JsonResponse
    {
        $position->update($request->validated());
        $position->load('children', 'workers', 'parent');

        return response()->json([
            'success' => true,
            'message' => 'Position updated successfully',
            'data' => $position,
        ]);
    }

    public function destroy(OrgPosition $position): JsonResponse
    {
        $position->workers()->update(['org_position_id' => null]);
        $position->children()->update(['parent_id' => null]);
        $position->delete();

        return response()->noContent();
    }
}
