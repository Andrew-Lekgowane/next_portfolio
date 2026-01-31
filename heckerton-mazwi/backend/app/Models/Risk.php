<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Risk extends Model
{
    use HasFactory;

    protected $fillable = [
        'risk_code',
        'title',
        'description',
        'category_id',
        'sub_category_id',
        'type_id',
        'age_id',
        'origin_id',
        'approach_id',
        'department_id',
        'owner_id',
        'impact_level_id',
        'likelihood_level_id',
        'inherent_score',
        'residual_score',
        'status',
        'tenant_id',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(RiskCategory::class, 'category_id');
    }

    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(RiskSubCategory::class, 'sub_category_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(RiskType::class, 'type_id');
    }

    public function age(): BelongsTo
    {
        return $this->belongsTo(RiskAge::class, 'age_id');
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(RiskOrigin::class, 'origin_id');
    }

    public function approach(): BelongsTo
    {
        return $this->belongsTo(RiskApproach::class, 'approach_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function impactLevel(): BelongsTo
    {
        return $this->belongsTo(RiskImpactRatingLevel::class, 'impact_level_id');
    }

    public function likelihoodLevel(): BelongsTo
    {
        return $this->belongsTo(RiskLikelihoodRatingLevel::class, 'likelihood_level_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function actionPlans(): HasMany
    {
        return $this->hasMany(RiskActionPlan::class);
    }
}
