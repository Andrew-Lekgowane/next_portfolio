<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Risk;
use App\Models\Asset;
use App\Models\Incident;
use App\Models\Audit;
use App\Models\Department;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $stats = [
            'risks' => [
                'total' => Risk::where('tenant_id', $tenantId)->count(),
                'high' => Risk::where('tenant_id', $tenantId)->where('inherent_score', '>=', 15)->count(),
                'open' => Risk::where('tenant_id', $tenantId)->where('status', 'Open')->count(),
            ],
            'assets' => [
                'total' => Asset::where('tenant_id', $tenantId)->count(),
            ],
            'incidents' => [
                'total' => Incident::where('tenant_id', $tenantId)->count(),
                'open' => Incident::where('tenant_id', $tenantId)->whereHas('status', fn($q) => $q->where('name', 'Open'))->count(),
            ],
            'audits' => [
                'total' => Audit::where('tenant_id', $tenantId)->count(),
                'in_progress' => Audit::where('tenant_id', $tenantId)->whereHas('status', fn($q) => $q->where('name', 'In Progress'))->count(),
            ],
        ];

        $modules = Module::where('is_disable', false)->get();
        $departments = Department::where('tenant_id', $tenantId)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => $stats,
                'modules' => $modules,
                'departments' => $departments,
            ],
        ]);
    }

    public function modules(): JsonResponse
    {
        $modules = Module::where('is_disable', false)->get();
        return response()->json(['success' => true, 'data' => $modules]);
    }
}
