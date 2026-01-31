<?php

namespace Database\Seeders;

use App\Models\Partner;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Module;
use App\Models\Department;
use App\Models\Site;
use App\Models\Location;
use App\Models\PriorityLevel;
use App\Models\RiskCategory;
use App\Models\RiskSubCategory;
use App\Models\RiskType;
use App\Models\RiskAge;
use App\Models\RiskOrigin;
use App\Models\RiskApproach;
use App\Models\RiskImpactRatingLevel;
use App\Models\RiskLikelihoodRatingLevel;
use App\Models\RiskActionPlanStatus;
use App\Models\AssetStatus;
use App\Models\AssetCategory;
use App\Models\AssetType;
use App\Models\Asset;
use App\Models\IncidentStatus;
use App\Models\IncidentCategory;
use App\Models\Incident;
use App\Models\AuditType;
use App\Models\AuditStatus;
use App\Models\Audit;
use App\Models\Risk;
use App\Models\RiskActionPlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProSuiteSeeder extends Seeder
{
    public function run(): void
    {
        // Partners
        $partner = Partner::firstOrCreate(
            ['partner_code' => 'ALPHA'],
            [
                'partner_name' => 'Alpha Advisory',
                'contact_email' => 'hello@alpha-advisory.demo',
                'is_active' => true,
            ]
        );

        // Tenants
        $tenant = Tenant::firstOrCreate(
            ['tenant_code' => 'ACME'],
            [
                'tenant_name' => 'Acme Financial Services',
                'name' => 'Acme Financial Services',
                'slug' => 'acme-financial-services',
                'email' => 'admin@acme-fs.demo',
                'partner_id' => $partner->id,
                'status' => 'active',
            ]
        );

        // Users
        $users = [
            ['name' => 'System Administrator', 'email' => 'lekgowaneak+admin@gmail.com', 'role' => 'admin'],
            ['name' => 'John Risk Manager', 'email' => 'lekgowaneak+riskmanager@gmail.com', 'role' => 'staff'],
            ['name' => 'Sarah Compliance Officer', 'email' => 'lekgowaneak+compliance@gmail.com', 'role' => 'staff'],
            ['name' => 'Mike Auditor', 'email' => 'lekgowaneak+auditor@gmail.com', 'role' => 'staff'],
            ['name' => 'Lisa Asset Manager', 'email' => 'lekgowaneak+assetmanager@gmail.com', 'role' => 'staff'],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make('password'),
                    'tenant_id' => $tenant->id,
                    'role' => $userData['role'],
                ]
            );
        }

        // Modules
        $modules = [
            ['slug' => 'risk', 'name' => 'Risk Management', 'alias_name' => 'Risk'],
            ['slug' => 'asset', 'name' => 'Asset Management', 'alias_name' => 'Asset'],
            ['slug' => 'compliance', 'name' => 'Compliance Management', 'alias_name' => 'Compliance'],
            ['slug' => 'governance', 'name' => 'Governance Management', 'alias_name' => 'Governance'],
            ['slug' => 'incident', 'name' => 'Incident Management', 'alias_name' => 'Incident'],
            ['slug' => 'audit', 'name' => 'Audit Management', 'alias_name' => 'Audit'],
            ['slug' => 'performance', 'name' => 'Performance Management', 'alias_name' => 'Performance'],
        ];

        foreach ($modules as $module) {
            Module::updateOrCreate(['slug' => $module['slug']], $module);
        }

        // Departments
        $departments = [
            'Executive Management',
            'Finance',
            'Operations',
            'Information Technology',
            'Human Resources',
            'Legal & Compliance',
            'Internal Audit',
        ];

        foreach ($departments as $dept) {
            Department::updateOrCreate(
                ['name' => $dept, 'tenant_id' => $tenant->id],
                ['name' => $dept, 'tenant_id' => $tenant->id]
            );
        }

        // Sites
        $sites = [
            ['name' => 'Head Office', 'code' => 'HO-001', 'city' => 'Johannesburg'],
            ['name' => 'Cape Town Branch', 'code' => 'CT-001', 'city' => 'Cape Town'],
        ];

        foreach ($sites as $site) {
            Site::updateOrCreate(
                ['code' => $site['code']],
                array_merge($site, ['tenant_id' => $tenant->id])
            );
        }

        // Locations
        $headOffice = Site::where('code', 'HO-001')->first();
        $locations = [
            ['name' => 'Server Room A', 'floor' => 'Ground'],
            ['name' => 'Executive Floor', 'floor' => '10'],
            ['name' => 'IT Department', 'floor' => '5'],
        ];

        foreach ($locations as $location) {
            Location::updateOrCreate(
                ['name' => $location['name'], 'site_id' => $headOffice->id],
                array_merge($location, ['site_id' => $headOffice->id, 'tenant_id' => $tenant->id])
            );
        }

        // Priority Levels
        $priorities = [
            ['name' => 'Critical', 'level' => 1, 'color' => '#dc2626'],
            ['name' => 'High', 'level' => 2, 'color' => '#f97316'],
            ['name' => 'Medium', 'level' => 3, 'color' => '#eab308'],
            ['name' => 'Low', 'level' => 4, 'color' => '#22c55e'],
        ];

        foreach ($priorities as $priority) {
            PriorityLevel::updateOrCreate(['name' => $priority['name']], $priority);
        }

        // Risk Categories
        $riskCategories = [
            'Strategic Risk',
            'Operational Risk',
            'Financial Risk',
            'Compliance Risk',
            'Technology Risk',
        ];

        foreach ($riskCategories as $cat) {
            RiskCategory::updateOrCreate(
                ['name' => $cat, 'tenant_id' => $tenant->id],
                ['name' => $cat, 'tenant_id' => $tenant->id]
            );
        }

        // Risk Sub Categories
        $financialCat = RiskCategory::where('name', 'Financial Risk')->first();
        $techCat = RiskCategory::where('name', 'Technology Risk')->first();
        $complianceCat = RiskCategory::where('name', 'Compliance Risk')->first();

        $subCategories = [
            ['name' => 'Market Risk', 'category_id' => $financialCat->id],
            ['name' => 'Credit Risk', 'category_id' => $financialCat->id],
            ['name' => 'Cyber Security', 'category_id' => $techCat->id],
            ['name' => 'Data Privacy', 'category_id' => $complianceCat->id],
        ];

        foreach ($subCategories as $subCat) {
            RiskSubCategory::updateOrCreate(
                ['name' => $subCat['name'], 'tenant_id' => $tenant->id],
                array_merge($subCat, ['tenant_id' => $tenant->id])
            );
        }

        // Risk Types
        $riskTypes = [
            ['name' => 'Strategic Objective', 'prefix' => 'STR'],
            ['name' => 'Operational Objective', 'prefix' => 'OPR'],
        ];

        foreach ($riskTypes as $type) {
            RiskType::updateOrCreate(['name' => $type['name']], $type);
        }

        // Risk Ages
        foreach (['Emerging', 'Recurring', 'Retired'] as $age) {
            RiskAge::updateOrCreate(['name' => $age], ['name' => $age]);
        }

        // Risk Origins
        foreach (['Internal', 'External', 'Third Party'] as $origin) {
            RiskOrigin::updateOrCreate(['name' => $origin], ['name' => $origin]);
        }

        // Risk Approaches
        foreach (['Accept', 'Mitigate', 'Transfer', 'Avoid'] as $approach) {
            RiskApproach::updateOrCreate(['name' => $approach], ['name' => $approach]);
        }

        // Risk Impact Rating Levels
        $impactLevels = [
            ['name' => 'Insignificant', 'value' => 1, 'color' => '#22c55e'],
            ['name' => 'Minor', 'value' => 2, 'color' => '#84cc16'],
            ['name' => 'Moderate', 'value' => 3, 'color' => '#eab308'],
            ['name' => 'Major', 'value' => 4, 'color' => '#f97316'],
            ['name' => 'Catastrophic', 'value' => 5, 'color' => '#dc2626'],
        ];

        foreach ($impactLevels as $level) {
            RiskImpactRatingLevel::updateOrCreate(['name' => $level['name']], $level);
        }

        // Risk Likelihood Rating Levels
        $likelihoodLevels = [
            ['name' => 'Rare', 'value' => 1, 'color' => '#22c55e'],
            ['name' => 'Unlikely', 'value' => 2, 'color' => '#84cc16'],
            ['name' => 'Possible', 'value' => 3, 'color' => '#eab308'],
            ['name' => 'Likely', 'value' => 4, 'color' => '#f97316'],
            ['name' => 'Almost Certain', 'value' => 5, 'color' => '#dc2626'],
        ];

        foreach ($likelihoodLevels as $level) {
            RiskLikelihoodRatingLevel::updateOrCreate(['name' => $level['name']], $level);
        }

        // Risk Action Plan Statuses
        $actionStatuses = [
            ['name' => 'Not Started', 'color' => '#6b7280'],
            ['name' => 'In Progress', 'color' => '#3b82f6'],
            ['name' => 'On Hold', 'color' => '#f97316'],
            ['name' => 'Completed', 'color' => '#22c55e'],
            ['name' => 'Overdue', 'color' => '#dc2626'],
        ];

        foreach ($actionStatuses as $status) {
            RiskActionPlanStatus::updateOrCreate(['name' => $status['name']], $status);
        }

        // Asset Statuses
        $assetStatuses = [
            ['name' => 'Active', 'color' => '#22c55e'],
            ['name' => 'Inactive', 'color' => '#6b7280'],
            ['name' => 'Under Maintenance', 'color' => '#f97316'],
            ['name' => 'Disposed', 'color' => '#dc2626'],
        ];

        foreach ($assetStatuses as $status) {
            AssetStatus::updateOrCreate(['name' => $status['name']], $status);
        }

        // Incident Statuses
        $incidentStatuses = [
            ['name' => 'Open', 'color' => '#dc2626'],
            ['name' => 'In Progress', 'color' => '#f97316'],
            ['name' => 'Resolved', 'color' => '#22c55e'],
            ['name' => 'Closed', 'color' => '#6b7280'],
        ];

        foreach ($incidentStatuses as $status) {
            IncidentStatus::updateOrCreate(['name' => $status['name']], $status);
        }

        // Audit Types
        foreach (['Internal Audit', 'External Audit', 'Compliance Audit', 'IT Audit'] as $type) {
            AuditType::updateOrCreate(['name' => $type], ['name' => $type]);
        }

        // Audit Statuses
        $auditStatuses = [
            ['name' => 'Planning', 'color' => '#6b7280'],
            ['name' => 'In Progress', 'color' => '#3b82f6'],
            ['name' => 'Review', 'color' => '#f97316'],
            ['name' => 'Completed', 'color' => '#22c55e'],
        ];

        foreach ($auditStatuses as $status) {
            AuditStatus::updateOrCreate(['name' => $status['name']], $status);
        }

        // ============================================
        // DEMO DATA - Risks, Assets, Incidents, Audits
        // ============================================

        // Get lookup data
        $itDept = Department::where('name', 'Information Technology')->where('tenant_id', $tenant->id)->first();
        $financeDept = Department::where('name', 'Finance')->where('tenant_id', $tenant->id)->first();
        $opsDept = Department::where('name', 'Operations')->where('tenant_id', $tenant->id)->first();
        $legalDept = Department::where('name', 'Legal & Compliance')->where('tenant_id', $tenant->id)->first();
        $hrDept = Department::where('name', 'Human Resources')->where('tenant_id', $tenant->id)->first();

        $techCat = RiskCategory::where('name', 'Technology Risk')->where('tenant_id', $tenant->id)->first();
        $financialCat = RiskCategory::where('name', 'Financial Risk')->where('tenant_id', $tenant->id)->first();
        $operationalCat = RiskCategory::where('name', 'Operational Risk')->where('tenant_id', $tenant->id)->first();
        $complianceCat = RiskCategory::where('name', 'Compliance Risk')->where('tenant_id', $tenant->id)->first();
        $strategicCat = RiskCategory::where('name', 'Strategic Risk')->where('tenant_id', $tenant->id)->first();

        $impactHigh = RiskImpactRatingLevel::where('value', 4)->first();
        $impactCritical = RiskImpactRatingLevel::where('value', 5)->first();
        $impactMedium = RiskImpactRatingLevel::where('value', 3)->first();
        $impactLow = RiskImpactRatingLevel::where('value', 2)->first();

        $likelihoodHigh = RiskLikelihoodRatingLevel::where('value', 4)->first();
        $likelihoodMedium = RiskLikelihoodRatingLevel::where('value', 3)->first();
        $likelihoodLow = RiskLikelihoodRatingLevel::where('value', 2)->first();

        // ============================================
        // RISKS (5 demo risks)
        // ============================================
        $risks = [
            [
                'risk_code' => 'RSK-001',
                'title' => 'Cybersecurity Breach',
                'description' => 'Risk of unauthorized access to sensitive data through cyber attacks, phishing, or malware.',
                'category_id' => $techCat?->id,
                'department_id' => $itDept?->id,
                'impact_level_id' => $impactCritical?->id,
                'likelihood_level_id' => $likelihoodHigh?->id,
                'inherent_score' => 20,
                'residual_score' => 12,
                'status' => 'Open',
            ],
            [
                'risk_code' => 'RSK-002',
                'title' => 'Market Volatility Impact',
                'description' => 'Exposure to financial losses due to sudden market fluctuations and economic downturns.',
                'category_id' => $financialCat?->id,
                'department_id' => $financeDept?->id,
                'impact_level_id' => $impactHigh?->id,
                'likelihood_level_id' => $likelihoodMedium?->id,
                'inherent_score' => 12,
                'residual_score' => 8,
                'status' => 'Mitigating',
            ],
            [
                'risk_code' => 'RSK-003',
                'title' => 'POPIA Non-Compliance',
                'description' => 'Risk of regulatory penalties due to non-compliance with Protection of Personal Information Act.',
                'category_id' => $complianceCat?->id,
                'department_id' => $legalDept?->id,
                'impact_level_id' => $impactHigh?->id,
                'likelihood_level_id' => $likelihoodLow?->id,
                'inherent_score' => 8,
                'residual_score' => 4,
                'status' => 'Mitigating',
            ],
            [
                'risk_code' => 'RSK-004',
                'title' => 'Key Personnel Departure',
                'description' => 'Loss of critical knowledge and skills due to resignation of key employees.',
                'category_id' => $operationalCat?->id,
                'department_id' => $hrDept?->id,
                'impact_level_id' => $impactMedium?->id,
                'likelihood_level_id' => $likelihoodMedium?->id,
                'inherent_score' => 9,
                'residual_score' => 6,
                'status' => 'Open',
            ],
            [
                'risk_code' => 'RSK-005',
                'title' => 'Supply Chain Disruption',
                'description' => 'Operational delays due to vendor failures or logistics disruptions.',
                'category_id' => $operationalCat?->id,
                'department_id' => $opsDept?->id,
                'impact_level_id' => $impactMedium?->id,
                'likelihood_level_id' => $likelihoodLow?->id,
                'inherent_score' => 6,
                'residual_score' => 4,
                'status' => 'Closed',
            ],
        ];

        // Create risks with varied created_at dates for percentage calculations
        $riskDates = [
            'RSK-001' => now()->subDays(5),      // This month
            'RSK-002' => now()->subDays(10),     // This month
            'RSK-003' => now()->subMonths(1)->subDays(5),  // Last month
            'RSK-004' => now()->subMonths(1)->subDays(10), // Last month
            'RSK-005' => now()->subMonths(2),    // 2 months ago
        ];

        foreach ($risks as $riskData) {
            $risk = Risk::updateOrCreate(
                ['risk_code' => $riskData['risk_code'], 'tenant_id' => $tenant->id],
                array_merge($riskData, ['tenant_id' => $tenant->id])
            );
            // Update created_at for percentage calculations
            if (isset($riskDates[$riskData['risk_code']])) {
                $risk->created_at = $riskDates[$riskData['risk_code']];
                $risk->save();
            }
        }

        // ============================================
        // ASSET CATEGORIES & TYPES
        // ============================================
        $assetCategories = ['IT Hardware', 'Software', 'Facilities', 'Vehicles'];

        foreach ($assetCategories as $catName) {
            AssetCategory::updateOrCreate(
                ['name' => $catName, 'tenant_id' => $tenant->id],
                ['name' => $catName, 'tenant_id' => $tenant->id]
            );
        }

        $hardwareCat = AssetCategory::where('name', 'IT Hardware')->where('tenant_id', $tenant->id)->first();
        $softwareCat = AssetCategory::where('name', 'Software')->where('tenant_id', $tenant->id)->first();
        $facilitiesCat = AssetCategory::where('name', 'Facilities')->where('tenant_id', $tenant->id)->first();

        $assetTypes = [
            ['name' => 'Server', 'category_id' => $hardwareCat?->id],
            ['name' => 'Laptop', 'category_id' => $hardwareCat?->id],
            ['name' => 'Network Equipment', 'category_id' => $hardwareCat?->id],
            ['name' => 'Enterprise Software', 'category_id' => $softwareCat?->id],
            ['name' => 'Generator', 'category_id' => $facilitiesCat?->id],
        ];

        foreach ($assetTypes as $type) {
            AssetType::updateOrCreate(
                ['name' => $type['name'], 'tenant_id' => $tenant->id],
                array_merge($type, ['tenant_id' => $tenant->id])
            );
        }

        $activeStatus = AssetStatus::where('name', 'Active')->first();
        $maintenanceStatus = AssetStatus::where('name', 'Under Maintenance')->first();
        $serverRoom = Location::where('name', 'Server Room A')->first();

        // ============================================
        // ASSETS (5 demo assets)
        // ============================================
        $assets = [
            [
                'asset_code' => 'AST-001',
                'name' => 'Primary Database Server',
                'description' => 'Main production database server hosting critical applications.',
                'category_id' => $hardwareCat?->id,
                'type_id' => AssetType::where('name', 'Server')->first()?->id,
                'status_id' => $activeStatus?->id,
                'location_id' => $serverRoom?->id,
                'value' => 125000,
                'purchase_date' => '2024-03-15',
            ],
            [
                'asset_code' => 'AST-002',
                'name' => 'ERP System License',
                'description' => 'SAP Business One enterprise license for 50 users.',
                'category_id' => $softwareCat?->id,
                'type_id' => AssetType::where('name', 'Enterprise Software')->first()?->id,
                'status_id' => $activeStatus?->id,
                'location_id' => null,
                'value' => 85000,
                'purchase_date' => '2024-01-01',
            ],
            [
                'asset_code' => 'AST-003',
                'name' => 'Core Network Switch Cluster',
                'description' => 'Cisco Catalyst switches for main network backbone.',
                'category_id' => $hardwareCat?->id,
                'type_id' => AssetType::where('name', 'Network Equipment')->first()?->id,
                'status_id' => $activeStatus?->id,
                'location_id' => $serverRoom?->id,
                'value' => 45000,
                'purchase_date' => '2024-06-20',
            ],
            [
                'asset_code' => 'AST-004',
                'name' => 'Backup Generator',
                'description' => '500kVA diesel generator for emergency power.',
                'category_id' => $facilitiesCat?->id,
                'type_id' => AssetType::where('name', 'Generator')->first()?->id,
                'status_id' => $maintenanceStatus?->id,
                'location_id' => null,
                'value' => 350000,
                'purchase_date' => '2023-08-10',
            ],
            [
                'asset_code' => 'AST-005',
                'name' => 'Executive Laptops Fleet',
                'description' => '15 Dell XPS laptops for executive team.',
                'category_id' => $hardwareCat?->id,
                'type_id' => AssetType::where('name', 'Laptop')->first()?->id,
                'status_id' => $activeStatus?->id,
                'location_id' => null,
                'value' => 225000,
                'purchase_date' => '2025-01-05',
            ],
        ];

        // Create assets with varied created_at dates for percentage calculations
        $assetDates = [
            'AST-001' => now()->subDays(3),      // This month
            'AST-002' => now()->subDays(8),      // This month
            'AST-003' => now()->subDays(15),     // This month
            'AST-004' => now()->subMonths(1)->subDays(5),  // Last month
            'AST-005' => now()->subMonths(1)->subDays(12), // Last month
        ];

        foreach ($assets as $assetData) {
            $asset = Asset::updateOrCreate(
                ['asset_code' => $assetData['asset_code'], 'tenant_id' => $tenant->id],
                array_merge($assetData, ['tenant_id' => $tenant->id])
            );
            // Update created_at for percentage calculations
            if (isset($assetDates[$assetData['asset_code']])) {
                $asset->created_at = $assetDates[$assetData['asset_code']];
                $asset->save();
            }
        }

        // ============================================
        // INCIDENT CATEGORIES
        // ============================================
        $incidentCategories = ['IT Security', 'System Outage', 'Data Breach', 'Physical Security', 'Compliance'];

        foreach ($incidentCategories as $catName) {
            IncidentCategory::updateOrCreate(
                ['name' => $catName, 'tenant_id' => $tenant->id],
                ['name' => $catName, 'tenant_id' => $tenant->id]
            );
        }

        $securityCat = IncidentCategory::where('name', 'IT Security')->where('tenant_id', $tenant->id)->first();
        $outageCat = IncidentCategory::where('name', 'System Outage')->where('tenant_id', $tenant->id)->first();
        $breachCat = IncidentCategory::where('name', 'Data Breach')->where('tenant_id', $tenant->id)->first();

        $openStatus = IncidentStatus::where('name', 'Open')->first();
        $inProgressStatus = IncidentStatus::where('name', 'In Progress')->first();
        $resolvedStatus = IncidentStatus::where('name', 'Resolved')->first();

        $criticalPriority = PriorityLevel::where('name', 'Critical')->first();
        $highPriority = PriorityLevel::where('name', 'High')->first();
        $mediumPriority = PriorityLevel::where('name', 'Medium')->first();

        // ============================================
        // INCIDENTS (5 demo incidents)
        // ============================================
        $incidents = [
            [
                'incident_code' => 'INC-001',
                'title' => 'Phishing Attack Detected',
                'description' => 'Multiple employees received sophisticated phishing emails attempting to steal credentials.',
                'category_id' => $securityCat?->id,
                'status_id' => $inProgressStatus?->id,
                'priority_id' => $criticalPriority?->id,
                'department_id' => $itDept?->id,
                'reported_at' => '2026-01-28 09:30:00',
            ],
            [
                'incident_code' => 'INC-002',
                'title' => 'Email Server Outage',
                'description' => 'Exchange server experienced unexpected downtime affecting all email communications.',
                'category_id' => $outageCat?->id,
                'status_id' => $resolvedStatus?->id,
                'priority_id' => $highPriority?->id,
                'department_id' => $itDept?->id,
                'reported_at' => '2026-01-25 14:15:00',
            ],
            [
                'incident_code' => 'INC-003',
                'title' => 'Unauthorized Data Access Attempt',
                'description' => 'Security logs show attempted unauthorized access to customer database.',
                'category_id' => $breachCat?->id,
                'status_id' => $openStatus?->id,
                'priority_id' => $criticalPriority?->id,
                'department_id' => $itDept?->id,
                'reported_at' => '2026-01-29 16:45:00',
            ],
            [
                'incident_code' => 'INC-004',
                'title' => 'Network Performance Degradation',
                'description' => 'Users reporting slow network speeds across Cape Town branch.',
                'category_id' => $outageCat?->id,
                'status_id' => $inProgressStatus?->id,
                'priority_id' => $mediumPriority?->id,
                'department_id' => $itDept?->id,
                'reported_at' => '2026-01-27 11:00:00',
            ],
            [
                'incident_code' => 'INC-005',
                'title' => 'Backup Failure Alert',
                'description' => 'Nightly backup job failed for financial database.',
                'category_id' => $outageCat?->id,
                'status_id' => $resolvedStatus?->id,
                'priority_id' => $highPriority?->id,
                'department_id' => $itDept?->id,
                'reported_at' => '2026-01-24 06:00:00',
            ],
        ];

        // Create incidents with varied created_at dates for percentage calculations
        $incidentDates = [
            'INC-001' => now()->subDays(2),      // This month
            'INC-002' => now()->subDays(5),      // This month
            'INC-003' => now()->subDays(1),      // This month
            'INC-004' => now()->subMonths(1)->subDays(3),  // Last month
            'INC-005' => now()->subMonths(1)->subDays(6),  // Last month
        ];

        foreach ($incidents as $incidentData) {
            $incident = Incident::updateOrCreate(
                ['incident_code' => $incidentData['incident_code'], 'tenant_id' => $tenant->id],
                array_merge($incidentData, ['tenant_id' => $tenant->id])
            );
            // Update created_at for percentage calculations
            if (isset($incidentDates[$incidentData['incident_code']])) {
                $incident->created_at = $incidentDates[$incidentData['incident_code']];
                $incident->save();
            }
        }

        // ============================================
        // AUDITS (5 demo audits)
        // ============================================
        $internalAuditType = AuditType::where('name', 'Internal Audit')->first();
        $complianceAuditType = AuditType::where('name', 'Compliance Audit')->first();
        $itAuditType = AuditType::where('name', 'IT Audit')->first();

        $planningStatus = AuditStatus::where('name', 'Planning')->first();
        $auditInProgressStatus = AuditStatus::where('name', 'In Progress')->first();
        $completedStatus = AuditStatus::where('name', 'Completed')->first();

        $audits = [
            [
                'audit_code' => 'AUD-001',
                'title' => 'Annual IT Security Audit',
                'objective' => 'Comprehensive review of IT security controls, access management, and vulnerability assessment.',
                'type_id' => $itAuditType?->id,
                'status_id' => $auditInProgressStatus?->id,
                'department_id' => $itDept?->id,
                'planned_start_date' => '2026-01-15',
                'planned_end_date' => '2026-02-28',
            ],
            [
                'audit_code' => 'AUD-002',
                'title' => 'POPIA Compliance Assessment',
                'objective' => 'Assessment of compliance with Protection of Personal Information Act requirements.',
                'type_id' => $complianceAuditType?->id,
                'status_id' => $auditInProgressStatus?->id,
                'department_id' => $legalDept?->id,
                'planned_start_date' => '2026-01-20',
                'planned_end_date' => '2026-03-15',
            ],
            [
                'audit_code' => 'AUD-003',
                'title' => 'Financial Controls Review',
                'objective' => 'Review of financial reporting controls and segregation of duties.',
                'type_id' => $internalAuditType?->id,
                'status_id' => $planningStatus?->id,
                'department_id' => $financeDept?->id,
                'planned_start_date' => '2026-02-01',
                'planned_end_date' => '2026-03-31',
            ],
            [
                'audit_code' => 'AUD-004',
                'title' => 'Vendor Management Audit',
                'objective' => 'Assessment of third-party vendor risk management processes.',
                'type_id' => $internalAuditType?->id,
                'status_id' => $completedStatus?->id,
                'department_id' => $opsDept?->id,
                'planned_start_date' => '2025-11-01',
                'planned_end_date' => '2025-12-31',
            ],
            [
                'audit_code' => 'AUD-005',
                'title' => 'HR Policy Compliance Review',
                'objective' => 'Review of HR policies and procedures for regulatory compliance.',
                'type_id' => $complianceAuditType?->id,
                'status_id' => $planningStatus?->id,
                'department_id' => $hrDept?->id,
                'planned_start_date' => '2026-03-01',
                'planned_end_date' => '2026-04-30',
            ],
        ];

        // Create audits with varied created_at dates for percentage calculations
        $auditDates = [
            'AUD-001' => now()->subDays(15),     // This month
            'AUD-002' => now()->subDays(10),     // This month
            'AUD-003' => now()->subDays(5),      // This month
            'AUD-004' => now()->subMonths(1)->subDays(10), // Last month
            'AUD-005' => now()->subMonths(2),    // 2 months ago
        ];

        foreach ($audits as $auditData) {
            $audit = Audit::updateOrCreate(
                ['audit_code' => $auditData['audit_code'], 'tenant_id' => $tenant->id],
                array_merge($auditData, ['tenant_id' => $tenant->id])
            );
            // Update created_at for percentage calculations
            if (isset($auditDates[$auditData['audit_code']])) {
                $audit->created_at = $auditDates[$auditData['audit_code']];
                $audit->save();
            }
        }

        // ============================================
        // RISK ACTION PLANS (seeded from risks)
        // ============================================
        $actionPlanStatuses = RiskActionPlanStatus::all()->keyBy('name');
        $users = User::where('tenant_id', $tenant->id)->get();

        $actionPlans = [
            [
                'risk_code' => 'RSK-001',
                'title' => 'Implement Advanced Firewall Rules',
                'description' => 'Deploy next-generation firewall with intrusion detection capabilities.',
                'status' => 'In Progress',
                'due_date' => now()->addDays(30),
            ],
            [
                'risk_code' => 'RSK-001',
                'title' => 'Security Awareness Training',
                'description' => 'Conduct mandatory cybersecurity training for all employees.',
                'status' => 'Not Started',
                'due_date' => now()->addDays(45),
            ],
            [
                'risk_code' => 'RSK-002',
                'title' => 'Diversify Investment Portfolio',
                'description' => 'Review and rebalance investment portfolio to reduce market exposure.',
                'status' => 'In Progress',
                'due_date' => now()->addDays(60),
            ],
            [
                'risk_code' => 'RSK-002',
                'title' => 'Implement Hedging Strategy',
                'description' => 'Establish currency and interest rate hedging mechanisms.',
                'status' => 'Not Started',
                'due_date' => now()->addDays(90),
            ],
            [
                'risk_code' => 'RSK-003',
                'title' => 'POPIA Gap Assessment',
                'description' => 'Conduct comprehensive gap analysis against POPIA requirements.',
                'status' => 'Completed',
                'due_date' => now()->subDays(10),
            ],
            [
                'risk_code' => 'RSK-003',
                'title' => 'Update Privacy Policies',
                'description' => 'Revise all privacy policies and consent forms for POPIA compliance.',
                'status' => 'In Progress',
                'due_date' => now()->addDays(20),
            ],
            [
                'risk_code' => 'RSK-004',
                'title' => 'Knowledge Transfer Program',
                'description' => 'Implement structured knowledge transfer and documentation program.',
                'status' => 'In Progress',
                'due_date' => now()->addDays(45),
            ],
            [
                'risk_code' => 'RSK-004',
                'title' => 'Succession Planning',
                'description' => 'Develop succession plans for all critical positions.',
                'status' => 'Not Started',
                'due_date' => now()->addDays(60),
            ],
            [
                'risk_code' => 'RSK-005',
                'title' => 'Vendor Risk Assessment',
                'description' => 'Complete risk assessment of all critical vendors.',
                'status' => 'Completed',
                'due_date' => now()->subDays(30),
            ],
            [
                'risk_code' => 'RSK-005',
                'title' => 'Alternative Supplier Contracts',
                'description' => 'Establish contracts with backup suppliers for critical materials.',
                'status' => 'Completed',
                'due_date' => now()->subDays(15),
            ],
        ];

        foreach ($actionPlans as $index => $planData) {
            $risk = Risk::where('risk_code', $planData['risk_code'])->where('tenant_id', $tenant->id)->first();
            if ($risk) {
                RiskActionPlan::updateOrCreate(
                    ['title' => $planData['title'], 'risk_id' => $risk->id, 'tenant_id' => $tenant->id],
                    [
                        'risk_id' => $risk->id,
                        'title' => $planData['title'],
                        'description' => $planData['description'],
                        'status_id' => $actionPlanStatuses[$planData['status']]?->id,
                        'assignee_id' => $users[$index % $users->count()]?->id,
                        'due_date' => $planData['due_date'],
                        'tenant_id' => $tenant->id,
                    ]
                );
            }
        }

        $this->command->info('ProSuite demo data seeded successfully!');
    }
}
