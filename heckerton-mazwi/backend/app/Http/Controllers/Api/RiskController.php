<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\RiskImpactRatingLevel;
use App\Models\RiskLikelihoodRatingLevel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RiskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $risks = Risk::with(['category', 'department', 'owner', 'impactLevel', 'likelihoodLevel'])
            ->where('tenant_id', $tenantId)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json(['success' => true, 'data' => $risks]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'nullable|exists:risk_categories,id',
            'department_id' => 'nullable|exists:departments,id',
            'impact_level_id' => 'nullable|exists:risk_impact_rating_levels,id',
            'likelihood_level_id' => 'nullable|exists:risk_likelihood_rating_levels,id',
        ]);

        $validated['tenant_id'] = $request->user()->tenant_id;
        $validated['owner_id'] = $request->user()->id;
        $validated['risk_code'] = 'RSK-' . str_pad(Risk::count() + 1, 4, '0', STR_PAD_LEFT);
        
        if ($validated['impact_level_id'] && $validated['likelihood_level_id']) {
            $impact = RiskImpactRatingLevel::find($validated['impact_level_id']);
            $likelihood = RiskLikelihoodRatingLevel::find($validated['likelihood_level_id']);
            $validated['inherent_score'] = $impact->value * $likelihood->value;
        }

        $risk = Risk::create($validated);

        return response()->json(['success' => true, 'data' => $risk], 201);
    }

    public function show(Request $request, Risk $risk): JsonResponse
    {
        if ($risk->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $risk->load(['category', 'subCategory', 'department', 'owner', 'impactLevel', 'likelihoodLevel', 'actionPlans']);

        return response()->json(['success' => true, 'data' => $risk]);
    }

    public function update(Request $request, Risk $risk): JsonResponse
    {
        if ($risk->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'nullable|exists:risk_categories,id',
            'status' => 'sometimes|string',
        ]);

        $risk->update($validated);

        return response()->json(['success' => true, 'data' => $risk]);
    }

    public function destroy(Request $request, Risk $risk): JsonResponse
    {
        if ($risk->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $risk->delete();

        return response()->json(['success' => true, 'message' => 'Risk deleted']);
    }
}
