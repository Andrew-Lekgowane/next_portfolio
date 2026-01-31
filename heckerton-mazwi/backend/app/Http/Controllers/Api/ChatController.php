<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;
use App\Models\Risk;
use App\Models\RiskActionPlan;
use App\Models\Asset;
use App\Models\Incident;
use App\Models\Audit;
use App\Models\Department;
use App\Models\RiskCategory;
use App\Models\RiskImpactRatingLevel;
use App\Models\RiskLikelihoodRatingLevel;

class ChatController extends Controller
{
    /**
     * Handle chat message and return AI response.
     */
    public function chat(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:2000',
            'conversation' => 'array',
            'conversation.*.role' => 'required_with:conversation|in:user,assistant,system,tool',
            'conversation.*.content' => 'required_with:conversation|string|nullable',
        ]);

        $userMessage = $request->input('message');
        $conversation = $request->input('conversation', []);
        $user = $request->user();
        $tenantId = $user?->tenant_id;

        // Fetch relevant data based on user's tenant
        $dataContext = $this->getDataContext($tenantId, $userMessage);
        $lookupData = $this->getLookupData($tenantId);

        // Build messages array with system prompt
        $messages = [
            [
                'role' => 'system',
                'content' => 'You are Mazwi, the AI assistant for ProSuite GRC (Governance, Risk, and Compliance) platform. You help users with:

- **Risk Management**: Creating risks, risk registers, risk assessments, action plans, risk controls, impact/likelihood ratings
- **Asset Management**: Managing organizational assets, asset categories, asset tracking
- **Compliance Management**: Compliance frameworks (POPIA, King IV, ISO 27001, GDPR), requirements tracking, assessments
- **Incident Management**: Reporting incidents, tracking resolution, incident categories
- **Audit Management**: Planning audits, audit findings, audit reports

You understand GRC terminology and best practices. Be concise, professional, and helpful. Guide users through the ProSuite platform features.

**IMPORTANT: You can CREATE RISKS for users.** When a user asks you to create a risk, use the create_risk function. Extract the risk details from their message and create it. If they don\'t provide all details, use sensible defaults or ask for clarification.

' . $lookupData . '

' . $dataContext . '

When answering questions about the user\'s data, use the information provided above. If you don\'t have specific data, say so and offer to help them add or find it.'
            ],
        ];

        // Add conversation history
        foreach ($conversation as $msg) {
            $messages[] = [
                'role' => $msg['role'],
                'content' => $msg['content'],
            ];
        }

        // Add current user message
        $messages[] = [
            'role' => 'user',
            'content' => $userMessage,
        ];

        // Define function for creating risks
        $tools = [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'create_risk',
                    'description' => 'Create a new risk in the risk register. Use this when the user asks to create, add, or register a new risk.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'title' => [
                                'type' => 'string',
                                'description' => 'The title/name of the risk',
                            ],
                            'description' => [
                                'type' => 'string',
                                'description' => 'Detailed description of the risk',
                            ],
                            'category' => [
                                'type' => 'string',
                                'description' => 'Risk category (Strategic Risk, Operational Risk, Financial Risk, Compliance Risk, Technology Risk)',
                            ],
                            'department' => [
                                'type' => 'string',
                                'description' => 'Department responsible for the risk',
                            ],
                            'impact' => [
                                'type' => 'string',
                                'description' => 'Impact level (Insignificant, Minor, Moderate, Major, Catastrophic)',
                            ],
                            'likelihood' => [
                                'type' => 'string',
                                'description' => 'Likelihood level (Rare, Unlikely, Possible, Likely, Almost Certain)',
                            ],
                            'status' => [
                                'type' => 'string',
                                'description' => 'Risk status (Open, Mitigating, Closed)',
                                'default' => 'Open',
                            ],
                        ],
                        'required' => ['title'],
                    ],
                ],
            ],
        ];

        try {
            $response = OpenAI::chat()->create([
                'model' => 'gpt-3.5-turbo',
                'messages' => $messages,
                'tools' => $tools,
                'tool_choice' => 'auto',
                'max_tokens' => 500,
                'temperature' => 0.7,
            ]);

            $responseMessage = $response->choices[0]->message;
            $responseArray = $responseMessage->toArray();

            // Check if the model wants to call a function
            if (!empty($responseArray['tool_calls'])) {
                $toolCall = $responseArray['tool_calls'][0];
                $functionName = $toolCall['function']['name'] ?? null;
                $functionArgs = json_decode($toolCall['function']['arguments'] ?? '{}', true);

                if ($functionName === 'create_risk') {
                    $result = $this->createRisk($tenantId, $functionArgs);

                    // Add the function result to messages and get final response
                    $messages[] = $responseArray;
                    $messages[] = [
                        'role' => 'tool',
                        'tool_call_id' => $toolCall['id'],
                        'content' => json_encode($result),
                    ];

                    $finalResponse = OpenAI::chat()->create([
                        'model' => 'gpt-3.5-turbo',
                        'messages' => $messages,
                        'max_tokens' => 500,
                        'temperature' => 0.7,
                    ]);

                    $assistantMessage = $finalResponse->choices[0]->message->toArray()['content'] ?? 'I apologize, but I could not generate a response.';

                    return response()->json([
                        'success' => true,
                        'message' => $assistantMessage,
                        'action' => 'risk_created',
                        'risk' => $result['risk'] ?? null,
                    ]);
                }
            }

            $assistantMessage = $responseArray['content'] ?? 'I apologize, but I could not generate a response.';

            return response()->json([
                'success' => true,
                'message' => $assistantMessage,
            ]);
        } catch (\Exception $e) {
            Log::error('ChatBot Error: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Sorry, I encountered an error. Please try again later.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Create a risk from chatbot function call.
     */
    private function createRisk(?int $tenantId, array $args): array
    {
        if (!$tenantId) {
            return ['success' => false, 'error' => 'No tenant context'];
        }

        try {
            // Get next risk code
            $lastRisk = Risk::where('tenant_id', $tenantId)->orderBy('id', 'desc')->first();
            $nextNumber = $lastRisk ? (int)substr($lastRisk->risk_code, 4) + 1 : 1;
            $riskCode = 'RSK-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

            // Find category
            $category = null;
            if (!empty($args['category'])) {
                $category = RiskCategory::where('tenant_id', $tenantId)
                    ->where('name', 'like', '%' . $args['category'] . '%')
                    ->first();
            }
            if (!$category) {
                $category = RiskCategory::where('tenant_id', $tenantId)->first();
            }

            // Find department
            $department = null;
            if (!empty($args['department'])) {
                $department = Department::where('tenant_id', $tenantId)
                    ->where('name', 'like', '%' . $args['department'] . '%')
                    ->first();
            }
            if (!$department) {
                $department = Department::where('tenant_id', $tenantId)->first();
            }

            // Find impact level
            $impactLevel = null;
            if (!empty($args['impact'])) {
                $impactLevel = RiskImpactRatingLevel::where('name', 'like', '%' . $args['impact'] . '%')->first();
            }
            if (!$impactLevel) {
                $impactLevel = RiskImpactRatingLevel::where('name', 'Moderate')->first();
            }

            // Find likelihood level
            $likelihoodLevel = null;
            if (!empty($args['likelihood'])) {
                $likelihoodLevel = RiskLikelihoodRatingLevel::where('name', 'like', '%' . $args['likelihood'] . '%')->first();
            }
            if (!$likelihoodLevel) {
                $likelihoodLevel = RiskLikelihoodRatingLevel::where('name', 'Possible')->first();
            }

            // Calculate inherent score
            $inherentScore = ($impactLevel?->value ?? 3) * ($likelihoodLevel?->value ?? 3);

            $risk = Risk::create([
                'tenant_id' => $tenantId,
                'risk_code' => $riskCode,
                'title' => $args['title'],
                'description' => $args['description'] ?? null,
                'category_id' => $category?->id,
                'department_id' => $department?->id,
                'impact_level_id' => $impactLevel?->id,
                'likelihood_level_id' => $likelihoodLevel?->id,
                'inherent_score' => $inherentScore,
                'residual_score' => $inherentScore,
                'status' => $args['status'] ?? 'Open',
            ]);

            return [
                'success' => true,
                'message' => "Risk '{$risk->title}' created successfully with code {$risk->risk_code}",
                'risk' => [
                    'id' => $risk->id,
                    'risk_code' => $risk->risk_code,
                    'title' => $risk->title,
                    'category' => $category?->name,
                    'department' => $department?->name,
                    'inherent_score' => $inherentScore,
                    'status' => $risk->status,
                ],
            ];
        } catch (\Exception $e) {
            Log::error('Risk Creation Error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get lookup data for risk creation.
     */
    private function getLookupData(?int $tenantId): string
    {
        if (!$tenantId) {
            return '';
        }

        $context = "**Available Options for Risk Creation:**\n\n";

        $categories = RiskCategory::where('tenant_id', $tenantId)->pluck('name')->toArray();
        $context .= "**Categories:** " . implode(', ', $categories) . "\n";

        $departments = Department::where('tenant_id', $tenantId)->pluck('name')->toArray();
        $context .= "**Departments:** " . implode(', ', $departments) . "\n";

        $impacts = RiskImpactRatingLevel::pluck('name')->toArray();
        $context .= "**Impact Levels:** " . implode(', ', $impacts) . "\n";

        $likelihoods = RiskLikelihoodRatingLevel::pluck('name')->toArray();
        $context .= "**Likelihood Levels:** " . implode(', ', $likelihoods) . "\n\n";

        return $context;
    }

    /**
     * Get relevant data context based on user's query and tenant.
     */
    private function getDataContext(?int $tenantId, string $userMessage): string
    {
        if (!$tenantId) {
            return '';
        }

        $context = "**Current User's Data Summary:**\n\n";
        $messageLower = strtolower($userMessage);

        // Always include summary stats
        $riskCount = Risk::where('tenant_id', $tenantId)->count();
        $assetCount = Asset::where('tenant_id', $tenantId)->count();
        $incidentCount = Incident::where('tenant_id', $tenantId)->count();
        $auditCount = Audit::where('tenant_id', $tenantId)->count();

        $context .= "**Overview:**\n";
        $context .= "- Total Risks: {$riskCount}\n";
        $context .= "- Total Assets: {$assetCount}\n";
        $context .= "- Total Incidents: {$incidentCount}\n";
        $context .= "- Total Audits: {$auditCount}\n\n";

        // Include detailed data based on what user is asking about
        if ($this->isAskingAbout($messageLower, ['risk', 'risks', 'risk register', 'high risk', 'risk score', 'action plan', 'control', 'assessment', 'mitigation', 'residual', 'inherent'])) {
            $risks = Risk::where('tenant_id', $tenantId)
                ->with(['category', 'department', 'impactLevel', 'likelihoodLevel'])
                ->orderBy('inherent_score', 'desc')
                ->get();

            if ($risks->count() > 0) {
                // Risk statistics
                $highRisks = $risks->where('inherent_score', '>=', 15)->count();
                $mediumRisks = $risks->whereBetween('inherent_score', [8, 14])->count();
                $lowRisks = $risks->where('inherent_score', '<', 8)->count();
                $openRisks = $risks->where('status', 'Open')->count();
                $mitigatingRisks = $risks->where('status', 'Mitigating')->count();
                $closedRisks = $risks->where('status', 'Closed')->count();

                // Calculate percentage change vs last month
                $startOfThisMonth = now()->startOfMonth();
                $startOfLastMonth = now()->subMonth()->startOfMonth();
                $endOfLastMonth = now()->subMonth()->endOfMonth();

                $risksThisMonth = $risks->filter(fn($r) => $r->created_at >= $startOfThisMonth)->count();
                $risksLastMonth = Risk::where('tenant_id', $tenantId)
                    ->whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])
                    ->count();

                $percentageChange = $risksLastMonth > 0
                    ? round((($risksThisMonth - $risksLastMonth) / $risksLastMonth) * 100, 1)
                    : ($risksThisMonth > 0 ? 100 : 0);
                $changeDirection = $percentageChange >= 0 ? 'increase' : 'decrease';
                $percentageChange = abs($percentageChange);

                // High risks change
                $highRisksThisMonth = $risks->filter(fn($r) => $r->created_at >= $startOfThisMonth && $r->inherent_score >= 15)->count();
                $highRisksLastMonth = Risk::where('tenant_id', $tenantId)
                    ->where('inherent_score', '>=', 15)
                    ->whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])
                    ->count();
                $highRiskChange = $highRisksLastMonth > 0
                    ? round((($highRisksThisMonth - $highRisksLastMonth) / $highRisksLastMonth) * 100, 1)
                    : ($highRisksThisMonth > 0 ? 100 : 0);

                $context .= "**Risk Statistics (Stats Cards):**\n";
                $context .= "- Total Risks: {$risks->count()}\n";
                $context .= "- Risks This Month: {$risksThisMonth}\n";
                $context .= "- Risks Last Month: {$risksLastMonth}\n";
                $context .= "- Percentage Change vs Last Month: {$percentageChange}% {$changeDirection}\n";
                $context .= "- By Severity: High ({$highRisks}), Medium ({$mediumRisks}), Low ({$lowRisks})\n";
                $context .= "- High Risks Change vs Last Month: {$highRiskChange}%\n";
                $context .= "- By Status: Open ({$openRisks}), Mitigating ({$mitigatingRisks}), Closed ({$closedRisks})\n\n";

                // Risk by category
                $risksByCategory = $risks->groupBy(fn($r) => $r->category?->name ?? 'Uncategorized');
                $context .= "**Risks by Category:**\n";
                foreach ($risksByCategory as $category => $catRisks) {
                    $context .= "- {$category}: {$catRisks->count()} risks\n";
                }
                $context .= "\n";

                // Risk by department
                $risksByDept = $risks->groupBy(fn($r) => $r->department?->name ?? 'Unassigned');
                $context .= "**Risks by Department:**\n";
                foreach ($risksByDept as $dept => $deptRisks) {
                    $avgScore = round($deptRisks->avg('inherent_score'), 1);
                    $context .= "- {$dept}: {$deptRisks->count()} risks (avg score: {$avgScore})\n";
                }
                $context .= "\n";

                // Top 10 highest risks
                $context .= "**Top 10 Highest Risks:**\n";
                foreach ($risks->take(10) as $risk) {
                    $category = $risk->category?->name ?? 'N/A';
                    $dept = $risk->department?->name ?? 'N/A';
                    $residual = $risk->residual_score ?? 'N/A';
                    $context .= "- [{$risk->risk_code}] {$risk->title}\n";
                    $context .= "  Category: {$category} | Dept: {$dept} | Inherent: {$risk->inherent_score} | Residual: {$residual} | Status: {$risk->status}\n";
                }
                $context .= "\n";

                // Action Plans from database
                $actionPlans = RiskActionPlan::where('tenant_id', $tenantId)
                    ->with(['risk', 'status', 'assignee'])
                    ->get();

                if ($actionPlans->count() > 0) {
                    $completedPlans = $actionPlans->filter(fn($p) => $p->status?->name === 'Completed')->count();
                    $inProgressPlans = $actionPlans->filter(fn($p) => $p->status?->name === 'In Progress')->count();
                    $notStartedPlans = $actionPlans->filter(fn($p) => $p->status?->name === 'Not Started')->count();
                    $overduePlans = $actionPlans->filter(fn($p) => $p->status?->name === 'Overdue')->count();

                    $context .= "**Action Plans Stats (from Stats Cards):**\n";
                    $context .= "- Total Action Plans: {$actionPlans->count()}\n";
                    $context .= "- Completed: {$completedPlans}\n";
                    $context .= "- In Progress: {$inProgressPlans}\n";
                    $context .= "- Not Started: {$notStartedPlans}\n";
                    $context .= "- Overdue: {$overduePlans}\n\n";

                    $context .= "**Action Plans Details:**\n";
                    foreach ($actionPlans->take(10) as $plan) {
                        $riskCode = $plan->risk?->risk_code ?? 'N/A';
                        $riskTitle = $plan->risk?->title ?? 'N/A';
                        $assignee = $plan->assignee?->name ?? 'Unassigned';
                        $status = $plan->status?->name ?? 'Unknown';
                        $dueDate = $plan->due_date ? $plan->due_date->format('Y-m-d') : 'No due date';
                        $priority = ($plan->risk?->inherent_score ?? 0) >= 15 ? 'High' : (($plan->risk?->inherent_score ?? 0) >= 8 ? 'Medium' : 'Low');
                        $context .= "- {$plan->title} | Risk: [{$riskCode}] {$riskTitle} | Assignee: {$assignee} | Due: {$dueDate} | Priority: {$priority} | Status: {$status}\n";
                    }
                    $context .= "\n";
                }

                // Risk Controls Stats (derived from categories)
                $controlsData = [];
                $effectiveCount = 0;
                $partialCount = 0;
                $ineffectiveCount = 0;

                foreach ($risksByCategory as $category => $catRisks) {
                    $avgInherent = round($catRisks->avg('inherent_score'), 1);
                    $avgResidual = round($catRisks->avg('residual_score') ?? $avgInherent, 1);
                    $effectiveness = $avgResidual < $avgInherent * 0.5 ? 'Effective' : ($avgResidual < $avgInherent * 0.8 ? 'Partially Effective' : 'Ineffective');

                    if ($effectiveness === 'Effective') $effectiveCount++;
                    elseif ($effectiveness === 'Partially Effective') $partialCount++;
                    else $ineffectiveCount++;

                    $controlsData[] = [
                        'category' => $category,
                        'risks' => $catRisks->count(),
                        'effectiveness' => $effectiveness,
                    ];
                }

                $totalControls = count($controlsData);
                $context .= "**Risk Controls Stats (from Stats Cards):**\n";
                $context .= "- Total Controls: {$totalControls}\n";
                $context .= "- Effective: {$effectiveCount}\n";
                $context .= "- Partially Effective: {$partialCount}\n";
                $context .= "- Ineffective: {$ineffectiveCount}\n\n";

                $context .= "**Risk Controls Details:**\n";
                foreach ($controlsData as $index => $control) {
                    $code = 'CTL-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT);
                    $context .= "- [{$code}] {$control['category']} Risk Control | Risks Covered: {$control['risks']} | Effectiveness: {$control['effectiveness']}\n";
                }
                $context .= "\n";

                // Risk Assessments Stats (derived from departments)
                $assessmentsData = [];
                $completedAssessments = 0;
                $inProgressAssessments = 0;
                $plannedAssessments = 0;
                $totalRisksFound = 0;

                foreach ($risksByDept as $dept => $deptRisks) {
                    $hasOpen = $deptRisks->where('status', 'Open')->count() > 0;
                    $hasClosed = $deptRisks->where('status', 'Closed')->count() > 0;
                    $status = $hasClosed && !$hasOpen ? 'Completed' : ($hasOpen ? 'In Progress' : 'Planned');

                    if ($status === 'Completed') $completedAssessments++;
                    elseif ($status === 'In Progress') $inProgressAssessments++;
                    else $plannedAssessments++;

                    $totalRisksFound += $deptRisks->count();

                    $assessmentsData[] = [
                        'department' => $dept,
                        'risks' => $deptRisks->count(),
                        'status' => $status,
                    ];
                }

                $totalAssessments = count($assessmentsData);
                $context .= "**Risk Assessments Stats (from Stats Cards):**\n";
                $context .= "- Total Assessments: {$totalAssessments}\n";
                $context .= "- Completed: {$completedAssessments}\n";
                $context .= "- In Progress: {$inProgressAssessments}\n";
                $context .= "- Planned: {$plannedAssessments}\n";
                $context .= "- Total Risks Found: {$totalRisksFound}\n\n";

                $context .= "**Risk Assessments Details:**\n";
                foreach ($assessmentsData as $index => $assessment) {
                    $code = 'ASM-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT);
                    $context .= "- [{$code}] {$assessment['department']} Risk Assessment | Risks Identified: {$assessment['risks']} | Status: {$assessment['status']}\n";
                }
                $context .= "\n";
            }
        }

        if ($this->isAskingAbout($messageLower, ['asset', 'assets', 'equipment', 'hardware', 'software'])) {
            $assets = Asset::where('tenant_id', $tenantId)
                ->with(['category', 'status'])
                ->limit(10)
                ->get();

            if ($assets->count() > 0) {
                $context .= "**Assets:**\n";
                foreach ($assets as $asset) {
                    $category = $asset->category?->name ?? 'N/A';
                    $status = $asset->status?->name ?? 'N/A';
                    $value = number_format($asset->value ?? 0);
                    $context .= "- [{$asset->asset_code}] {$asset->name} | Category: {$category} | Value: R{$value} | Status: {$status}\n";
                }
                $context .= "\n";
            }
        }

        if ($this->isAskingAbout($messageLower, ['incident', 'incidents', 'breach', 'issue', 'problem'])) {
            $incidents = Incident::where('tenant_id', $tenantId)
                ->with(['category', 'status'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            if ($incidents->count() > 0) {
                $context .= "**Recent Incidents:**\n";
                foreach ($incidents as $incident) {
                    $category = $incident->category?->name ?? 'N/A';
                    $status = $incident->status?->name ?? 'N/A';
                    $context .= "- [{$incident->incident_code}] {$incident->title} | Category: {$category} | Status: {$status}\n";
                }
                $context .= "\n";

                $openIncidents = Incident::where('tenant_id', $tenantId)
                    ->whereHas('status', fn($q) => $q->where('name', 'Open'))
                    ->count();
                $context .= "**Open Incidents:** {$openIncidents}\n\n";
            }
        }

        if ($this->isAskingAbout($messageLower, ['audit', 'audits', 'review', 'assessment'])) {
            $audits = Audit::where('tenant_id', $tenantId)
                ->with(['type', 'status', 'department'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            if ($audits->count() > 0) {
                $context .= "**Audits:**\n";
                foreach ($audits as $audit) {
                    $type = $audit->type?->name ?? 'N/A';
                    $status = $audit->status?->name ?? 'N/A';
                    $dept = $audit->department?->name ?? 'N/A';
                    $context .= "- [{$audit->audit_code}] {$audit->title} | Type: {$type} | Dept: {$dept} | Status: {$status}\n";
                }
                $context .= "\n";
            }
        }

        if ($this->isAskingAbout($messageLower, ['department', 'departments', 'team', 'teams'])) {
            $departments = Department::where('tenant_id', $tenantId)->get();

            if ($departments->count() > 0) {
                $context .= "**Departments:**\n";
                foreach ($departments as $dept) {
                    $context .= "- {$dept->name}\n";
                }
                $context .= "\n";
            }
        }

        return $context;
    }

    /**
     * Check if user message is asking about specific topics.
     */
    private function isAskingAbout(string $message, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (str_contains($message, $keyword)) {
                return true;
            }
        }
        return false;
    }
}
