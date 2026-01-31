<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditFinding extends Model
{
    use HasFactory;

    protected $fillable = [
        'audit_id', 'finding_code', 'title', 'description', 'severity',
        'status', 'recommendation', 'management_response', 'assignee_id',
        'due_date', 'tenant_id',
    ];

    protected $casts = ['due_date' => 'date'];

    public function audit(): BelongsTo
    {
        return $this->belongsTo(Audit::class);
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
