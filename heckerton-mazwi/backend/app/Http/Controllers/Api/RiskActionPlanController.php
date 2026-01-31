<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RiskActionPlan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RiskActionPlanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id;

        if (!$tenantId) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $plans = RiskActionPlan::where('tenant_id', $tenantId)
            ->with(['risk', 'status', 'assignee'])
            ->orderBy('due_date', 'asc')
            ->paginate(50);

        return response()->json([
            'success' => true,
            'data' => $plans,
        ]);
    }

    public function show(Request $request, $id): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id;

        $plan = RiskActionPlan::where('tenant_id', $tenantId)
            ->with(['risk', 'status', 'assignee'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $plan,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id;

        $validated = $request->validate([
            'risk_id' => 'required|exists:risks,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status_id' => 'nullable|exists:risk_action_plan_statuses,id',
            'assignee_id' => 'nullable|exists:users,id',
            'due_date' => 'nullable|date',
        ]);

        $plan = RiskActionPlan::create(array_merge($validated, ['tenant_id' => $tenantId]));

        return response()->json([
            'success' => true,
            'data' => $plan->load(['risk', 'status', 'assignee']),
            'message' => 'Action plan created successfully',
        ], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id;

        $plan = RiskActionPlan::where('tenant_id', $tenantId)->findOrFail($id);

        $validated = $request->validate([
            'risk_id' => 'sometimes|exists:risks,id',
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'status_id' => 'nullable|exists:risk_action_plan_statuses,id',
            'assignee_id' => 'nullable|exists:users,id',
            'due_date' => 'nullable|date',
            'completed_date' => 'nullable|date',
        ]);

        $plan->update($validated);

        return response()->json([
            'success' => true,
            'data' => $plan->load(['risk', 'status', 'assignee']),
            'message' => 'Action plan updated successfully',
        ]);
    }

    public function destroy(Request $request, $id): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id;

        $plan = RiskActionPlan::where('tenant_id', $tenantId)->findOrFail($id);
        $plan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Action plan deleted successfully',
        ]);
    }
}
