<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Audit;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AuditController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $audits = Audit::with(['type', 'status', 'department', 'leadAuditor', 'findings'])
            ->where('tenant_id', $tenantId)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json(['success' => true, 'data' => $audits]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'objective' => 'nullable|string',
            'scope' => 'nullable|string',
            'type_id' => 'nullable|exists:audit_types,id',
            'department_id' => 'nullable|exists:departments,id',
            'planned_start_date' => 'nullable|date',
            'planned_end_date' => 'nullable|date',
        ]);

        $validated['tenant_id'] = $request->user()->tenant_id;
        $validated['lead_auditor_id'] = $request->user()->id;
        $validated['audit_code'] = 'AUD-' . str_pad(Audit::count() + 1, 4, '0', STR_PAD_LEFT);

        $audit = Audit::create($validated);

        return response()->json(['success' => true, 'data' => $audit], 201);
    }

    public function show(Request $request, Audit $audit): JsonResponse
    {
        if ($audit->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $audit->load(['type', 'status', 'department', 'leadAuditor', 'findings']);

        return response()->json(['success' => true, 'data' => $audit]);
    }

    public function update(Request $request, Audit $audit): JsonResponse
    {
        if ($audit->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'status_id' => 'nullable|exists:audit_statuses,id',
            'actual_start_date' => 'nullable|date',
            'actual_end_date' => 'nullable|date',
        ]);

        $audit->update($validated);

        return response()->json(['success' => true, 'data' => $audit]);
    }

    public function destroy(Request $request, Audit $audit): JsonResponse
    {
        if ($audit->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $audit->delete();

        return response()->json(['success' => true, 'message' => 'Audit deleted']);
    }
}
