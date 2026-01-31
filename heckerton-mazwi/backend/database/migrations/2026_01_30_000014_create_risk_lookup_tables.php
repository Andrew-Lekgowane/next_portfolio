<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Risk Ages
        Schema::create('risk_ages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        // Risk Origins
        Schema::create('risk_origins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        // Risk Approaches
        Schema::create('risk_approaches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        // Risk Impact Rating Levels
        Schema::create('risk_impact_rating_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('value');
            $table->string('color', 7)->default('#6b7280');
            $table->timestamps();
        });

        // Risk Likelihood Rating Levels
        Schema::create('risk_likelihood_rating_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('value');
            $table->string('color', 7)->default('#6b7280');
            $table->timestamps();
        });

        // Risk Inherent Settings
        Schema::create('risk_inherent_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('min_score');
            $table->integer('max_score');
            $table->string('color', 7)->default('#6b7280');
            $table->timestamps();
        });

        // Risk Action Plan Statuses
        Schema::create('risk_action_plan_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color', 7)->default('#6b7280');
            $table->timestamps();
        });

        // Risk Action Plan Timeframes
        Schema::create('risk_action_plan_timeframes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('days');
            $table->timestamps();
        });

        // Risk Monitoring Frequencies
        Schema::create('risk_monitoring_frequencies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('days');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_monitoring_frequencies');
        Schema::dropIfExists('risk_action_plan_timeframes');
        Schema::dropIfExists('risk_action_plan_statuses');
        Schema::dropIfExists('risk_inherent_settings');
        Schema::dropIfExists('risk_likelihood_rating_levels');
        Schema::dropIfExists('risk_impact_rating_levels');
        Schema::dropIfExists('risk_approaches');
        Schema::dropIfExists('risk_origins');
        Schema::dropIfExists('risk_ages');
    }
};
