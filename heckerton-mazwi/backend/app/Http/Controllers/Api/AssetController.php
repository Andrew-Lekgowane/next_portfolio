<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AssetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $assets = Asset::with(['category', 'type', 'status', 'location', 'department'])
            ->where('tenant_id', $tenantId)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json(['success' => true, 'data' => $assets]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'nullable|exists:asset_categories,id',
            'type_id' => 'nullable|exists:asset_types,id',
            'location_id' => 'nullable|exists:locations,id',
            'value' => 'nullable|numeric',
        ]);

        $validated['tenant_id'] = $request->user()->tenant_id;
        $validated['owner_id'] = $request->user()->id;
        $validated['asset_code'] = 'AST-' . str_pad(Asset::count() + 1, 4, '0', STR_PAD_LEFT);

        $asset = Asset::create($validated);

        return response()->json(['success' => true, 'data' => $asset], 201);
    }

    public function show(Request $request, Asset $asset): JsonResponse
    {
        if ($asset->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $asset->load(['category', 'type', 'status', 'location', 'department', 'owner']);

        return response()->json(['success' => true, 'data' => $asset]);
    }

    public function update(Request $request, Asset $asset): JsonResponse
    {
        if ($asset->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'status_id' => 'nullable|exists:asset_statuses,id',
        ]);

        $asset->update($validated);

        return response()->json(['success' => true, 'data' => $asset]);
    }

    public function destroy(Request $request, Asset $asset): JsonResponse
    {
        if ($asset->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $asset->delete();

        return response()->json(['success' => true, 'message' => 'Asset deleted']);
    }
}
