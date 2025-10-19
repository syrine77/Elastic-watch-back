<?php

namespace Modules\Pointage\API;

use Illuminate\Http\Resources\Json\JsonResource;

class BadgeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'rfid' => $this->rfid,
            'type_id' => $this->type_id,
            'etat_id' => $this->etat_id,
            'actif' => (bool) $this->actif,
            'is_available' => $this->is_available,
            'is_affected' => $this->is_affected,
            
            // Relations
            'type' => $this->whenLoaded('type', function () {
                return [
                    'id' => $this->type->id,
                    'title' => $this->type->title,
                ];
            }),
            
            'etat' => $this->whenLoaded('etat', function () {
                return [
                    'id' => $this->etat->id,
                    'title' => $this->etat->title,
                    'color' => $this->etat->color,
                ];
            }),
            
            'affectedTo' => $this->whenLoaded('affectedTo', function () {
                if (!$this->affectedTo) {
                    return null;
                }
                
                return [
                    'id' => $this->affectedTo->id,
                    'user_id' => $this->affectedTo->user_id,
                    'description' => $this->affectedTo->description,
                    'date_affectation' => $this->affectedTo->date_affectation?->format('Y-m-d H:i:s'),
                    'user_full_name' => $this->affectedTo->user_full_name,
                    'user' => $this->affectedTo->user ? [
                        'id' => $this->affectedTo->user->id,
                        'name' => $this->affectedTo->user->name,
                        'prenom' => $this->affectedTo->user->prenom,
                        'email' => $this->affectedTo->user->email,
                    ] : null,
                ];
            }),
            
            'historique' => $this->whenLoaded('historique', function () {
                return AffectationBadgeResource::collection($this->historique);
            }),
            
            'ports' => $this->whenLoaded('ports', function () {
                return $this->ports->map(function ($port) {
                    return [
                        'id' => $port->id,
                        'code' => $port->code,
                        'label' => $port->label,
                    ];
                });
            }),
            
            'pointages_count' => $this->whenCounted('pointages'),
            
            // Métadonnées
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            'key' => $this->id, // Pour Ant Design Table
        ];
    }
}

