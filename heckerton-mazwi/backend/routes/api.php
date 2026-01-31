<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\RiskController;
use App\Http\Controllers\Api\AssetController;
use App\Http\Controllers\Api\IncidentController;
use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\LookupController;
use App\Http\Controllers\Api\RiskActionPlanController;

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['auth:sanctum'])->post('/chat', [ChatController::class, 'chat']);

// Dashboard & Modules
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/modules', [DashboardController::class, 'modules']);

    // Lookup data for forms
    Route::get('/risk-categories', [LookupController::class, 'riskCategories']);
    Route::get('/departments', [LookupController::class, 'departments']);
    Route::get('/risk-impact-levels', [LookupController::class, 'riskImpactLevels']);
    Route::get('/risk-likelihood-levels', [LookupController::class, 'riskLikelihoodLevels']);
    Route::get('/asset-categories', [LookupController::class, 'assetCategories']);
    Route::get('/asset-statuses', [LookupController::class, 'assetStatuses']);
    Route::get('/incident-categories', [LookupController::class, 'incidentCategories']);
    Route::get('/incident-statuses', [LookupController::class, 'incidentStatuses']);
    Route::get('/audit-types', [LookupController::class, 'auditTypes']);
    Route::get('/audit-statuses', [LookupController::class, 'auditStatuses']);

    // Risks
    Route::apiResource('risks', RiskController::class);

    // Risk Action Plans
    Route::apiResource('risk-action-plans', RiskActionPlanController::class);

    // Assets
    Route::apiResource('assets', AssetController::class);

    // Incidents
    Route::apiResource('incidents', IncidentController::class);

    // Audits
    Route::apiResource('audits', AuditController::class);
});
