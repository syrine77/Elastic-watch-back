<?php

namespace Modules\Pointage\Entities;

use Modules\User\Entities\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use OwenIt\Auditing\Contracts\Auditable;

// Fix by CH on 2024-03-06 , change structure of algorithm in arduino (the log is created by server)
// Updated to use User model instead of Employe
class Pointage extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'date',
        'sens',
        'rfid',
        'description',
        'badge_id',
        'user_id',        
        'porte_id',
    ];

    protected $casts = [
        'date' => 'datetime',
    ];

    protected $dates = [
        'date',
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected $table = 'pointages';

    public array $auditRelationships = [
        'user_id' => ['user' => 'name'],
        'badge_id' => ['badge' => 'rfid'],
        'porte_id' => ['porte' => 'label'],
    ];

    /**
     * Relation vers le badge
     */
    public function badge()
    {
        return $this->belongsTo(Badge::class, 'badge_id');
    }

    /**
     * Relation vers l'utilisateur (mis à jour)
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Alias pour compatibilité avec l'ancien code
     * @deprecated Utiliser user() à la place
     */
    public function employee()
    {
        return $this->user();
    }

    /**
     * Relation vers la porte/port
     */
    public function porte()
    {
        return $this->belongsTo(BadgePort::class, 'porte_id');
    }

    /**
     * Alias pour la porte (pour cohérence avec les autres modèles)
     */
    public function door()
    {
        return $this->porte();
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
     * Scope pour filtrer par RFID
     */
    public function scopeByRfid($query, $rfid)
    {
        return $query->where('rfid', $rfid);
    }

    /**
     * Accessor pour le nom de l'utilisateur
     */
    public function getUserNameAttribute()
    {
        return $this->user ? $this->user->name : 'Utilisateur non identifié';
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
     * Accessor pour l'heure seulement
     */
    public function getTimeOnlyAttribute()
    {
        return $this->date ? $this->date->format('H:i:s') : null;
    }

    /**
     * Accessor pour la date seulement
     */
    public function getDateOnlyAttribute()
    {
        return $this->date ? $this->date->format('Y-m-d') : null;
    }
}