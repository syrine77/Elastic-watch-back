<?php

namespace Modules\DataCollection\API;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DataCollectionResource extends JsonResource
{

    /**
     * Transform the resource into an array.
     *
     * @param  Request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'device_serial_number' => $this->device_serial_number,  
            'ip' => $this->ip,
            'date_event' => $this->date_event,
            'indice_id' => $this->indice_id,
            'capteur_id' => $this->capteur_id,
            'position_id' => $this->position_id,
            'valeur' => $this->valeur,
            'image' => $this->image,
            'level' => $this->level,
            'created_at' => $this->created_at,
        ];
    }
}
