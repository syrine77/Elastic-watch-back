<?php

namespace Modules\Pointage\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Badge extends Model implements Auditable
{
    use SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'id',
        'rfid',
        'type_id',
        'etat_id',
        'actif',
        'port_order' // AJOUT: Nouveau champ
    ];

    protected $casts = [
        'actif' => 'boolean',
        'port_order' => 'array' // AJOUT: Cast automatique JSON ↔ Array
    ];

    protected $table = 'badges';

    public array $auditRelationships = [
        'etat_id' => ['etat' => 'title'],
        'type_id' => ['type' => 'title'],
        'ports' => ['ports' => 'code'],
    ];

    public function type()
    {
        return $this->belongsTo(TypeBadge::class, 'type_id');
    }

    public function etat()
    {
        return $this->belongsTo(EtatBadge::class, 'etat_id');
    }

    /**
     * Relation vers l'affectation active (non terminée)
     */
    public function affectedTo()
    {
        return $this->hasOne(AffectationBadge::class, 'badge_id', 'id')
            ->whereNull('date_fin_affectation')
            ->latest('date_affectation');
    }

    /**
     * Relation vers l'affectation courante avec utilisateur
     */
    public function currentAffectation()
    {
        return $this->hasOne(AffectationBadge::class, 'badge_id', 'id')
            ->whereNull('date_fin_affectation')
            ->with(['user'])
            ->latest('date_affectation');
    }

    /**
     * Historique complet des affectations
     */
    public function historique()
    {
        return $this->hasMany(AffectationBadge::class, 'badge_id', 'id')
            ->with(['user'])
            ->orderBy('date_affectation', 'desc');
    }

    /**
     * Relation many-to-many avec les ports
     */
    public function ports()
    {
        return $this->belongsToMany(BadgePort::class, 'badge_badge_port', 'badge_id', 'badge_port_id');
    }

    /**
     * AJOUT: Relation pour les ports dans l'ordre défini
     */
    public function portsOrdered()
    {
        $ports = $this->ports;
        
        if (!$this->port_order || empty($this->port_order)) {
            return $ports;
        }

        // Trier selon port_order
        $ordered = collect();
        
        foreach ($this->port_order as $portId) {
            $port = $ports->where('id', $portId)->first();
            if ($port) {
                $ordered->push($port);
            }
        }
        
        // Ajouter les ports non ordonnés à la fin
        $remaining = $ports->whereNotIn('id', $this->port_order);
        
        return $ordered->concat($remaining);
    }

    /**
     * Pointages associés à ce badge
     */
    public function pointages()
    {
        return $this->hasMany(Pointage::class, 'badge_id', 'id');
    }

    /**
     * Méthode pour obtenir le nom de l'utilisateur affecté
     */
    public function getBadgeAffectedName()
    {
        return $this->hasOne(AffectationBadge::class, 'badge_id', 'id')
            ->whereNull('date_fin_affectation')
            ->with(['user:id,name,prenom,email']);
    }

    /**
     * Scope pour les badges actifs
     */
    public function scopeActive($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope pour les badges affectés
     */
    public function scopeAffected($query)
    {
        return $query->whereHas('affectedTo');
    }

    /**
     * Scope pour les badges non affectés
     */
    public function scopeNotAffected($query)
    {
        return $query->whereDoesntHave('affectedTo');
    }

    /**
     * Scope pour filtrer par type
     */
    public function scopeOfType($query, $typeId)
    {
        return $query->where('type_id', $typeId);
    }

    /**
     * Scope pour filtrer par état
     */
    public function scopeOfState($query, $etatId)
    {
        return $query->where('etat_id', $etatId);
    }

    /**
     * Accessor pour vérifier si le badge est disponible
     */
    public function getIsAvailableAttribute()
    {
        return $this->etat_id === 1 && !$this->affectedTo;
    }

    /**
     * Accessor pour vérifier si le badge est affecté
     */
    public function getIsAffectedAttribute()
    {
        return $this->affectedTo !== null;
    }

    /**
     * AJOUT: Méthode pour mettre à jour l'ordre des ports
     */
    public function updatePortOrder(array $portIds)
    {
        $this->update([
            'port_order' => $portIds
        ]);
        
        return $this;
    }

    /**
     * Méthode pour affecter le badge à un utilisateur
     */
    public function assignTo($userId, $description = null, $portIds = [], $portOrder = null)
    {
        // Vérifier si déjà affecté
        if ($this->affectedTo) {
            throw new \Exception('Ce badge est déjà affecté');
        }

        // Créer l'affectation
        $affectation = AffectationBadge::create([
            'badge_id' => $this->id,
            'user_id' => $userId,
            'description' => $description,
            'date_affectation' => now(),
        ]);

        // Mettre à jour le statut du badge
        $updateData = [
            'etat_id' => 2, // État "Affecté"
            'actif' => true,
        ];
        
        // AJOUT: Ajouter port_order si fourni
        if ($portOrder !== null) {
            $updateData['port_order'] = $portOrder;
        }
        
        $this->update($updateData);

        // Affecter les ports si fournis
        if (!empty($portIds)) {
            $this->ports()->sync($portIds);
        }

        return $affectation;
    }

    /**
     * Méthode pour désaffecter le badge
     */
    public function unassign()
    {
        $affectation = $this->affectedTo;
        
        if (!$affectation) {
            throw new \Exception('Ce badge n\'est pas affecté');
        }

        // Terminer l'affectation
        $affectation->update([
            'date_fin_affectation' => now(),
        ]);

        // Mettre à jour le statut du badge
        $this->update([
            'etat_id' => 1, // État "Disponible"
            'actif' => false,
            'port_order' => null // AJOUT: Reset l'ordre des ports
        ]);

        // Détacher tous les ports
        $this->ports()->detach();

        return $affectation;
    }
}