<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risks', function (Blueprint $table) {
            $table->id();
            $table->string('risk_code')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('risk_categories')->nullOnDelete();
            $table->foreignId('sub_category_id')->nullable()->constrained('risk_sub_categories')->nullOnDelete();
            $table->foreignId('type_id')->nullable()->constrained('risk_types')->nullOnDelete();
            $table->foreignId('age_id')->nullable()->constrained('risk_ages')->nullOnDelete();
            $table->foreignId('origin_id')->nullable()->constrained('risk_origins')->nullOnDelete();
            $table->foreignId('approach_id')->nullable()->constrained('risk_approaches')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('impact_level_id')->nullable()->constrained('risk_impact_rating_levels')->nullOnDelete();
            $table->foreignId('likelihood_level_id')->nullable()->constrained('risk_likelihood_rating_levels')->nullOnDelete();
            $table->integer('inherent_score')->nullable();
            $table->integer('residual_score')->nullable();
            $table->string('status')->default('Open');
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risks');
    }
};
