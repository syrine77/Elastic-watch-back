<?php

namespace Modules\Pointage\Entities;

use Modules\User\Entities\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessAttempt extends Model
{
    protected $table = 'access_attempts';

    protected $fillable = [
        'rfid',
        'badge_id',
        'user_id',
        'user_name',
        'attempted_at',
        'sens',
        'port_id',
        'port_label',
        'attempt_type',
        'description',
        'context',
        'severity'
    ];

    protected $casts = [
        'attempted_at' => 'datetime',
        'context' => 'array'
    ];

    protected $dates = [
        'attempted_at',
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

    public function port(): BelongsTo
    {
        return $this->belongsTo(BadgePort::class, 'port_id');
    }

    // Accesseurs
    public function getAttemptTypeFormattedAttribute()
    {
        $types = [
            'UNAUTHORIZED_PORT' => 'Unauthorized Port',
            'BADGE_NOT_FOUND' => 'Badge Not Found',
            'BADGE_INACTIVE' => 'Inactive Badge'
        ];

        return $types[$this->attempt_type] ?? $this->attempt_type;
    }

    public function getSeverityColorAttribute()
    {
        return [
            'LOW' => '#52c41a',
            'MEDIUM' => '#fa8c16',
            'HIGH' => '#ff4d4f'
        ][$this->severity] ?? '#d9d9d9';
    }

    public function getSensFormattedAttribute()
    {
        $mapping = [
            'in' => 'Entrée',
            'out' => 'Sortie',
            'ENTREE' => 'Entrée',
            'SORTIE' => 'Sortie',
            'IN' => 'Entrée',
            'OUT' => 'Sortie'
        ];

        return $mapping[$this->sens] ?? $this->sens;
    }

    // Scopes
    public function scopeToday($query)
    {
        return $query->whereDate('attempted_at', today());
    }

    public function scopeByType($query, $type)
    {
        return $query->where('attempt_type', $type);
    }

    public function scopeBySeverity($query, $severity)
    {
        return $query->where('severity', $severity);
    }

    public function scopeByPort($query, $portId)
    {
        return $query->where('port_id', $portId);
    }

    public function scopeByBadge($query, $badgeId)
    {
        return $query->where('badge_id', $badgeId);
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('attempted_at', [$startDate, $endDate]);
    }

    // Méthodes statiques pour créer des tentatives
    public static function createUnauthorizedPortAttempt($rfid, $badge, $user, $portId, $portLabel, $sens, $attemptedAt, $authorizedPorts = [])
    {
        return self::create([
            'rfid' => $rfid,
            'badge_id' => $badge ? $badge->id : null,
            'user_id' => $user ? $user->id : null,
            'user_name' => $user ? $user->name : 'Unknown',
            'attempted_at' => $attemptedAt,
            'sens' => $sens,
            'port_id' => $portId,
            'port_label' => $portLabel,
            'attempt_type' => 'UNAUTHORIZED_PORT',
            'description' => "Unauthorized access attempt with badge {$rfid} for port {$portLabel}",
            'context' => [
                'authorized_ports' => $authorizedPorts,
                'attempted_port' => $portId,
                'badge_active' => $badge ? $badge->actif : false,
                'user_assigned' => $user ? true : false
            ],
            'severity' => 'HIGH'
        ]);
    }

    public static function createBadgeNotFoundAttempt($rfid, $portId, $portLabel, $sens, $attemptedAt)
    {
        return self::create([
            'rfid' => $rfid,
            'badge_id' => null,
            'user_id' => null,
            'user_name' => 'Unknown',
            'attempted_at' => $attemptedAt,
            'sens' => $sens,
            'port_id' => $portId,
            'port_label' => $portLabel,
            'attempt_type' => 'BADGE_NOT_FOUND',
            'description' => "Access attempt with non-existent badge {$rfid}",
            'context' => [
                'attempted_port' => $portId,
                'rfid_attempted' => $rfid
            ],
            'severity' => 'MEDIUM'
        ]);
    }

    public static function createBadgeInactiveAttempt($rfid, $badge, $user, $portId, $portLabel, $sens, $attemptedAt)
    {
        return self::create([
            'rfid' => $rfid,
            'badge_id' => $badge->id,
            'user_id' => $user ? $user->id : null,
            'user_name' => $user ? $user->name : 'Unknown',
            'attempted_at' => $attemptedAt,
            'sens' => $sens,
            'port_id' => $portId,
            'port_label' => $portLabel,
            'attempt_type' => 'BADGE_INACTIVE',
            'description' => "Access attempt with inactive badge {$rfid}",
            'context' => [
                'attempted_port' => $portId,
                'badge_active' => $badge->actif,
                'badge_state_id' => $badge->etat_id,
                'user_assigned' => $user ? true : false
            ],
            'severity' => 'MEDIUM'
        ]);
    }
}