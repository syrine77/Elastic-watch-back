<?php

namespace Modules\Pointage\API;

use Illuminate\Http\Resources\Json\JsonResource;

class AffectationBadgeResource extends JsonResource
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
            'badge_id' => $this->badge_id,
            'user_id' => $this->user_id,
            'description' => $this->description,
            'commentaire' => $this->commentaire,
            'date_affectation' => $this->date_affectation?->format('Y-m-d H:i:s'),
            'date_fin_affectation' => $this->date_fin_affectation?->format('Y-m-d H:i:s'),
            'is_active' => $this->is_active,
            'duration_days' => $this->duration,
            'user_full_name' => $this->user_full_name,
            
            // Relations
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'prenom' => $this->user->prenom,
                    'email' => $this->user->email,
                    'full_name' => trim(($this->user->prenom ?? '') . ' ' . $this->user->name),
                ];
            }),
            
            'badge' => $this->whenLoaded('badge', function () {
                return [
                    'id' => $this->badge->id,
                    'rfid' => $this->badge->rfid,
                    'actif' => $this->badge->actif,
                    'type' => $this->badge->type?->title,
                    'etat' => [
                        'id' => $this->badge->etat?->id,
                        'title' => $this->badge->etat?->title,
                        'color' => $this->badge->etat?->color,
                    ],
                ];
            }),
            
            // Métadonnées
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}

