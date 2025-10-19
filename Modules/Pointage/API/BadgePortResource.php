<?php

namespace Modules\Pointage\API;

use Illuminate\Http\Resources\Json\JsonResource;

class BadgePortResource extends JsonResource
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
            'code' => $this->code,
            'label' => $this->label,
            'assigned' => $this->assigned ?? [],
            
            // Relations
            'badges' => $this->whenLoaded('badges', function () {
                return $this->badges->map(function ($badge) {
                    return [
                        'id' => $badge->id,
                        'rfid' => $badge->rfid,
                        'actif' => $badge->actif,
                        'affectedTo' => $badge->affectedTo ? [
                            'id' => $badge->affectedTo->id,
                            'user_full_name' => $badge->affectedTo->user_full_name,
                            'description' => $badge->affectedTo->description,
                        ] : null,
                    ];
                });
            }),
            
            'badges_count' => $this->whenCounted('badges'),
            'active_badges_count' => $this->when(
                isset($this->active_badges_count), 
                $this->active_badges_count
            ),
            
            // Métadonnées
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            'key' => $this->id, // Pour Ant Design Table
        ];
    }
}