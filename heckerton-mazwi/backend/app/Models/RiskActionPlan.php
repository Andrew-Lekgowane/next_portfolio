<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskActionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'risk_id', 'title', 'description', 'status_id', 'timeframe_id',
        'assignee_id', 'due_date', 'completed_date', 'tenant_id',
    ];

    protected $casts = [
        'due_date' => 'date',
        'completed_date' => 'date',
    ];

    public function risk(): BelongsTo
    {
        return $this->belongsTo(Risk::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(RiskActionPlanStatus::class, 'status_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
