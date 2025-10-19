<?php

namespace Modules\Pointage\API;

use Illuminate\Http\Resources\Json\JsonResource;

class AccessAttemptResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'rfid' => $this->rfid,
            'attempted_at' => $this->attempted_at->format('Y-m-d H:i:s'),
            'attempted_at_formatted' => $this->attempted_at->format('d/m/Y H:i:s'),
            'sens' => $this->sens,
            'sens_formatted' => $this->sens_formatted,
            'attempt_type' => $this->attempt_type,
            'attempt_type_formatted' => $this->attempt_type_formatted,
            'severity' => $this->severity,
            'severity_color' => $this->severity_color,
            'description' => $this->description,
            'user_name' => $this->user_name,
            'port_label' => $this->port_label,
            'context' => $this->context,
            
            // Relations
            'badge' => $this->when($this->relationLoaded('badge'), function () {
                return [
                    'id' => $this->badge->id,
                    'rfid' => $this->badge->rfid,
                    'actif' => $this->badge->actif,
                    'type' => $this->badge->type ? [
                        'id' => $this->badge->type->id,
                        'title' => $this->badge->type->title
                    ] : null,
                    'etat' => $this->badge->etat ? [
                        'id' => $this->badge->etat->id,
                        'title' => $this->badge->etat->title,
                        'color' => $this->badge->etat->color
                    ] : null
                ];
            }),
            
            'user' => $this->when($this->relationLoaded('user'), function () {
                return $this->user ? [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email
                ] : null;
            }),
            
            'port' => $this->when($this->relationLoaded('port'), function () {
                return $this->port ? [
                    'id' => $this->port->id,
                    'code' => $this->port->code,
                    'label' => $this->port->label
                ] : null;
            }),
            
            // Métadonnées
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            
            // Informations contextuelles
            'authorized_ports' => $this->when(
                isset($this->context['authorized_ports']), 
                $this->context['authorized_ports'] ?? []
            ),
            
            'is_critical' => $this->severity === 'HIGH',
            'is_unknown_user' => $this->user_name === 'Unknown',
            'has_badge' => $this->badge_id !== null,
            'has_user' => $this->user_id !== null,
            
            // Temps écoulé depuis la tentative
            'time_ago' => $this->attempted_at->diffForHumans(),
            'hours_ago' => $this->attempted_at->diffInHours(now()),
        ];
    }
}