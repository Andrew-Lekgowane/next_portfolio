<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class IncidentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $incidents = Incident::with(['category', 'status', 'priority', 'department', 'reporter', 'assignee'])
            ->where('tenant_id', $tenantId)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json(['success' => true, 'data' => $incidents]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'nullable|exists:incident_categories,id',
            'priority_id' => 'nullable|exists:priority_levels,id',
            'department_id' => 'nullable|exists:departments,id',
        ]);

        $validated['tenant_id'] = $request->user()->tenant_id;
        $validated['reporter_id'] = $request->user()->id;
        $validated['incident_code'] = 'INC-' . str_pad(Incident::count() + 1, 4, '0', STR_PAD_LEFT);
        $validated['reported_at'] = now();

        $incident = Incident::create($validated);

        return response()->json(['success' => true, 'data' => $incident], 201);
    }

    public function show(Request $request, Incident $incident): JsonResponse
    {
        if ($incident->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $incident->load(['category', 'status', 'priority', 'department', 'reporter', 'assignee']);

        return response()->json(['success' => true, 'data' => $incident]);
    }

    public function update(Request $request, Incident $incident): JsonResponse
    {
        if ($incident->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'status_id' => 'nullable|exists:incident_statuses,id',
            'resolution' => 'nullable|string',
        ]);

        $incident->update($validated);

        return response()->json(['success' => true, 'data' => $incident]);
    }

    public function destroy(Request $request, Incident $incident): JsonResponse
    {
        if ($incident->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $incident->delete();

        return response()->json(['success' => true, 'message' => 'Incident deleted']);
    }
}
