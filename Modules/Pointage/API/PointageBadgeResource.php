<?php

namespace Modules\Pointage\API;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PointageBadgeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'badge_id' => $this->badge_id,
            'user_id' => $this->user_id,
            'date' => $this->date?->format('Y-m-d H:i:s'),
            'date_formatted' => $this->date_formatted,
            'sens' => $this->sens,
            'sens_formatted' => $this->sens_formatted,
            'port' => $this->port,
            'description' => $this->description,
            'nbr_update' => $this->nbr_update,
            'edited' => $this->edited,
            'is_anomaly' => $this->is_anomaly,
            'status' => $this->status,
            'user_name' => $this->user_name,
            
            // Relations conditionnelles
            'badge' => $this->whenLoaded('badge', function () {
                return [
                    'id' => $this->badge->id,
                    'rfid' => $this->badge->rfid,
                    'actif' => $this->badge->actif,
                    'type' => $this->badge->type ? [
                        'id' => $this->badge->type->id,
                        'title' => $this->badge->type->title,
                    ] : null,
                    'etat' => $this->badge->etat ? [
                        'id' => $this->badge->etat->id,
                        'title' => $this->badge->etat->title,
                        'color' => $this->badge->etat->color,
                    ] : null,
                ];
            }),
            
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    // Ajoutez d'autres champs user selon vos besoins
                ];
            }),
            
            'door' => $this->whenLoaded('door', function () {
                return [
                    'id' => $this->door->id,
                    'code' => $this->door->code,
                    'label' => $this->door->label,
                ];
            }),
            
            // Métadonnées
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            'deleted_at' => $this->deleted_at?->format('Y-m-d H:i:s'),
            
            // Pour compatibilité avec les tableaux Ant Design
            'key' => $this->id,
            
            // Champs calculés supplémentaires
            'time_only' => $this->date?->format('H:i:s'),
            'date_only' => $this->date?->format('Y-m-d'),
            'weekday' => $this->date?->format('l'),
            'is_weekend' => $this->date ? $this->date->isWeekend() : false,
            'is_today' => $this->date ? $this->date->isToday() : false,
            
            // Indicateurs de qualité des données
            'data_quality' => [
                'has_user' => !is_null($this->user_id),
                'has_badge' => !is_null($this->badge_id),
                'is_modified' => $this->edited || $this->nbr_update > 0,
                'completeness_score' => $this->calculateCompletenessScore(),
            ],
        ];
    }
    
    /**
     * Calcule un score de complétude des données (0-100)
     */
    private function calculateCompletenessScore()
    {
        $score = 0;
        $maxScore = 100;
        
        // Données obligatoires (60% du score)
        if ($this->badge_id) $score += 30;
        if ($this->date) $score += 30;
        
        // Données importantes (30% du score)
        if ($this->user_id) $score += 20;
        if ($this->port) $score += 10;
        
        // Qualité des données (10% du score)
        if (!$this->edited) $score += 5;
        if ($this->nbr_update == 0) $score += 5;
        
        return min($score, $maxScore);
    }
    
    /**
     * Ajouter des données contextuelles selon le type de requête
     */
    public function with($request)
    {
        $additional = [];
        
        // Pour les rapports, ajouter des statistiques
        if ($request->route()->getName() === 'pointages.reports.*') {
            $additional['statistics'] = [
                'total_user_pointages_today' => $this->user ? 
                    \Modules\Pointage\Entities\PointageBadge::where('user_id', $this->user_id)
                        ->whereDate('date', $this->date?->format('Y-m-d'))
                        ->count() : 0,
            ];
        }
        
        // Pour l'administration, ajouter l'historique d'audit
        if ($request->has('include_audit') && $request->boolean('include_audit')) {
            $additional['audit_trail'] = $this->when(
                method_exists($this->resource, 'audits'),
                function() {
                    return $this->audits()->with('user')->latest()->take(5)->get()->map(function($audit) {
                        return [
                            'event' => $audit->event,
                            'old_values' => $audit->old_values,
                            'new_values' => $audit->new_values,
                            'user' => $audit->user?->name,
                            'created_at' => $audit->created_at->format('Y-m-d H:i:s'),
                        ];
                    });
                }
            );
        }
        
        return $additional;
    }
}