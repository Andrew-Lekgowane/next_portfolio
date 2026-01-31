<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Audit Types
        Schema::create('audit_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        // Audit Statuses
        Schema::create('audit_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color', 7)->default('#6b7280');
            $table->timestamps();
        });

        // Audits
        Schema::create('audits', function (Blueprint $table) {
            $table->id();
            $table->string('audit_code')->unique();
            $table->string('title');
            $table->text('objective')->nullable();
            $table->text('scope')->nullable();
            $table->foreignId('type_id')->nullable()->constrained('audit_types')->nullOnDelete();
            $table->foreignId('status_id')->nullable()->constrained('audit_statuses')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('lead_auditor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('planned_start_date')->nullable();
            $table->date('planned_end_date')->nullable();
            $table->date('actual_start_date')->nullable();
            $table->date('actual_end_date')->nullable();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->timestamps();
        });

        // Audit Findings
        Schema::create('audit_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('audits')->cascadeOnDelete();
            $table->string('finding_code');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('severity')->default('Medium');
            $table->string('status')->default('Open');
            $table->text('recommendation')->nullable();
            $table->text('management_response')->nullable();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_findings');
        Schema::dropIfExists('audits');
        Schema::dropIfExists('audit_statuses');
        Schema::dropIfExists('audit_types');
    }
};
