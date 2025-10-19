<?php

namespace Modules\Pointage\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class PointageBadgeAnomaly extends Model
{
    protected $table = 'pointage_badge_anomalies';

    protected $fillable = [
        'badge_id',
        'user_id',
        'date',
        'sens',
        'port',
        'description',
        'anomaly_type',
        'anomaly_details',
        'severity',
        'status',
        'corrected_at',
        'correction_reason',
        'corrected_by'
    ];

    protected $casts = [
        'date' => 'datetime',
        'anomaly_details' => 'array',
        'corrected_at' => 'datetime'
    ];

    protected $dates = [
        'date',
        'corrected_at',
        'created_at',
        'updated_at'
    ];

    // Relations
    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function door(): BelongsTo
    {
        return $this->belongsTo(BadgePort::class, 'port');
    }

    public function correctedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    // Accesseurs
    public function getAnomalyDetailsFormattedAttribute()
    {
        return collect($this->anomaly_details)->map(function($anomaly) {
            return [
                'type' => $anomaly['type'],
                'message' => $anomaly['message'],
                'severity' => $anomaly['severity']
            ];
        });
    }

    public function getSeverityColorAttribute()
    {
        return [
            'LOW' => '#52c41a',
            'MEDIUM' => '#fa8c16',
            'HIGH' => '#ff4d4f'
        ][$this->severity] ?? '#d9d9d9';
    }

    public function getStatusColorAttribute()
    {
        return [
            'PENDING' => '#fa8c16',
            'APPROVED' => '#52c41a',
            'REJECTED' => '#ff4d4f',
            'MODIFIED' => '#1890ff'
        ][$this->status] ?? '#d9d9d9';
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'PENDING');
    }

    public function scopeByDate($query, $date)
    {
        return $query->whereDate('date', $date);
    }

    public function scopeBySeverity($query, $severity)
    {
        return $query->where('severity', $severity);
    }
}