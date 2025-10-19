<?php
// AffectationBadge.php - Modèle amélioré

namespace Modules\Pointage\Entities;

use Modules\User\Entities\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class AffectationBadge extends Model implements Auditable
{
    use SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'affectation_badges';

    protected $fillable = [
        'id',
        'user_id',
        'badge_id',
        'date_fin_affectation',
        'date_affectation',
        'description',
        'commentaire',
    ];

    protected $dates = [
        'date_affectation',
        'date_fin_affectation',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'date_affectation' => 'datetime',
        'date_fin_affectation' => 'datetime',
    ];

    public array $auditRelationships = [
        'user_id' => ['user' => 'name'],
        'badge_id' => ['badge' => 'rfid'],
    ];

    /**
     * Relation vers l'utilisateur (employé)
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Alias pour la compatibilité avec l'ancien code
     */
    public function employee()
    {
        return $this->user();
    }

    /**
     * Relation vers le badge
     */
    public function badge()
    {
        return $this->belongsTo(Badge::class, 'badge_id');
    }

    /**
     * Scope pour les affectations actives
     */
    public function scopeActive($query)
    {
        return $query->whereNull('date_fin_affectation');
    }

    /**
     * Scope pour les affectations terminées
     */
    public function scopeTerminated($query)
    {
        return $query->whereNotNull('date_fin_affectation');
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
     * Accessor pour vérifier si l'affectation est active
     */
    public function getIsActiveAttribute()
    {
        return $this->date_fin_affectation === null;
    }

    /**
     * Accessor pour la durée d'affectation
     */
    public function getDurationAttribute()
    {
        $end = $this->date_fin_affectation ?? now();
        return $this->date_affectation->diffInDays($end);
    }

    /**
     * Accessor pour le nom complet de l'utilisateur
     */
    public function getUserFullNameAttribute()
    {
        if (!$this->user) {
            return $this->description ?: 'Utilisateur externe';
        }
        
        return trim(($this->user->prenom ?? '') . ' ' . $this->user->name);
    }

    /**
     * Méthode pour terminer l'affectation
     */
    public function terminate($reason = null)
    {
        $this->update([
            'date_fin_affectation' => now(),
            'commentaire' => $reason,
        ]);

        // Mettre à jour le badge
        $this->badge->update([
            'etat_id' => 1, // État "Disponible"
            'actif' => false,
        ]);

        return $this;
    }

    /**
     * Vérifier si l'affectation peut être modifiée
     */
    public function canBeModified()
    {
        return $this->is_active;
    }
}