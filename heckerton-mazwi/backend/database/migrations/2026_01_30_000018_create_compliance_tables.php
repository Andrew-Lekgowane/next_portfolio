<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Compliance Frameworks
        Schema::create('compliance_frameworks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->timestamps();
        });

        // Compliance Requirements
        Schema::create('compliance_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('framework_id')->constrained('compliance_frameworks')->cascadeOnDelete();
            $table->string('requirement_code');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status')->default('Not Assessed');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->timestamps();
        });

        // Compliance Assessments
        Schema::create('compliance_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requirement_id')->constrained('compliance_requirements')->cascadeOnDelete();
            $table->string('status')->default('Pending');
            $table->text('findings')->nullable();
            $table->text('recommendations')->nullable();
            $table->date('assessment_date')->nullable();
            $table->foreignId('assessor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_assessments');
        Schema::dropIfExists('compliance_requirements');
        Schema::dropIfExists('compliance_frameworks');
    }
};
