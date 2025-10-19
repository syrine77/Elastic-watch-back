<?php

namespace Modules\Pointage\Entities;

use Modules\User\Entities\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use OwenIt\Auditing\Contracts\Auditable;

class PointageBadge extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'id',
        'user_id',
        'badge_id',
        'date',
        'sens',
        'port',
        'nbr_update',
        'description',
        'edited'
    ];

    protected $casts = [
        'date' => 'datetime',
        'edited' => 'boolean',
        'nbr_update' => 'integer'
    ];

    protected $dates = [
        'date',
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected $table = 'pointage_badges';

    public array $auditRelationships = [
        'user_id' => ['user' => 'name'],
        'badge_id' => ['badge' => 'rfid'],
        'port' => ['door' => 'label'],
    ];

    /**
     * Relation vers le badge
     */
    public function badge()
    {
        return $this->belongsTo(Badge::class, 'badge_id');
    }

    /**
     * Relation vers l'utilisateur
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Alias pour compatibilité (si besoin)
     */
    public function employee()
    {
        return $this->user();
    }

    /**
     * Relation vers la porte/port
     */
    public function door()
    {
        return $this->belongsTo(BadgePort::class, 'port');
    }

    /**
     * Alias pour compatibilité
     */
    public function porte()
    {
        return $this->door();
    }

    /**
     * Scope pour les pointages d'aujourd'hui
     */
    public function scopeToday($query)
    {
        return $query->whereDate('date', today());
    }

    /**
     * Scope pour les pointages d'une période
     */
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Scope pour les entrées
     */
    public function scopeEntrees($query)
    {
        return $query->whereIn('sens', ['ENTREE', 'IN']);
    }

    /**
     * Scope pour les sorties
     */
    public function scopeSorties($query)
    {
        return $query->whereIn('sens', ['SORTIE', 'OUT']);
    }

    /**
     * Scope pour les pointages édités/anomalies
     */
    public function scopeAnomalies($query)
    {
        return $query->where(function($q) {
            $q->where('edited', true)
              ->orWhere('nbr_update', '>', 0)
              ->orWhereNull('user_id');
        });
    }

    /**
     * Scope pour filtrer par utilisateur
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope pour filtrer par badge
     */
    public function scopeForBadge($query, $badgeId)
    {
        return $query->where('badge_id', $badgeId);
    }

    /**
     * Scope pour filtrer par port
     */
    public function scopeForPort($query, $portId)
    {
        return $query->where('port', $portId);
    }

    /**
     * Accessor pour vérifier si c'est une anomalie
     */
    public function getIsAnomalyAttribute()
    {
        return $this->edited || $this->nbr_update > 0 || !$this->user_id;
    }

    /**
     * Accessor pour le nom complet de l'utilisateur
     */
    public function getUserNameAttribute()
    {
        if (!$this->user) {
            return 'Utilisateur non identifié';
        }
        
        return $this->user->name;
    }

    /**
     * Accessor pour le type de mouvement formaté
     */
    public function getSensFormattedAttribute()
    {
        $mapping = [
            'ENTREE' => 'Entrée',
            'SORTIE' => 'Sortie',
            'IN' => 'Entrée',
            'OUT' => 'Sortie'
        ];

        return $mapping[$this->sens] ?? $this->sens;
    }

    /**
     * Accessor pour la date formatée
     */
    public function getDateFormattedAttribute()
    {
        return $this->date ? $this->date->format('d/m/Y H:i:s') : null;
    }

    /**
     * Accessor pour le statut du pointage
     */
    public function getStatusAttribute()
    {
        if ($this->edited) {
            return 'Modifié';
        } elseif ($this->nbr_update > 0) {
            return 'Corrigé';
        } elseif (!$this->user_id) {
            return 'Sans utilisateur';
        } else {
            return 'Normal';
        }
    }

    /**
     * Méthode pour marquer comme édité
     */
    public function markAsEdited($reason = null)
    {
        $this->update([
            'edited' => true,
            'description' => $reason ? ($this->description . ' | Modifié: ' . $reason) : $this->description
        ]);
        
        $this->increment('nbr_update');
        
        return $this;
    }

    /**
     * Méthode pour obtenir l'historique des modifications
     */
    public function getModificationHistory()
    {
        return $this->audits()->with('user')->latest()->get();
    }
}