<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\RiskCategory;
use App\Models\Department;
use App\Models\RiskImpactRatingLevel;
use App\Models\RiskLikelihoodRatingLevel;
use App\Models\AssetCategory;
use App\Models\AssetStatus;
use App\Models\IncidentCategory;
use App\Models\IncidentStatus;
use App\Models\AuditType;
use App\Models\AuditStatus;

class LookupController extends Controller
{
    public function riskCategories(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $categories = RiskCategory::where('tenant_id', $tenantId)->get();
        
        return response()->json([
            'success' => true,
            'data' => $categories
        ]);
    }

    public function departments(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $departments = Department::where('tenant_id', $tenantId)->get();
        
        return response()->json([
            'success' => true,
            'data' => $departments
        ]);
    }

    public function riskImpactLevels(): JsonResponse
    {
        $levels = RiskImpactRatingLevel::orderBy('value')->get();
        
        return response()->json([
            'success' => true,
            'data' => $levels
        ]);
    }

    public function riskLikelihoodLevels(): JsonResponse
    {
        $levels = RiskLikelihoodRatingLevel::orderBy('value')->get();
        
        return response()->json([
            'success' => true,
            'data' => $levels
        ]);
    }

    public function assetCategories(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $categories = AssetCategory::where('tenant_id', $tenantId)->get();
        
        return response()->json([
            'success' => true,
            'data' => $categories
        ]);
    }

    public function assetStatuses(): JsonResponse
    {
        $statuses = AssetStatus::all();
        
        return response()->json([
            'success' => true,
            'data' => $statuses
        ]);
    }

    public function incidentCategories(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $categories = IncidentCategory::where('tenant_id', $tenantId)->get();
        
        return response()->json([
            'success' => true,
            'data' => $categories
        ]);
    }

    public function incidentStatuses(): JsonResponse
    {
        $statuses = IncidentStatus::all();
        
        return response()->json([
            'success' => true,
            'data' => $statuses
        ]);
    }

    public function auditTypes(): JsonResponse
    {
        $types = AuditType::all();
        
        return response()->json([
            'success' => true,
            'data' => $types
        ]);
    }

    public function auditStatuses(): JsonResponse
    {
        $statuses = AuditStatus::all();
        
        return response()->json([
            'success' => true,
            'data' => $statuses
        ]);
    }
}
