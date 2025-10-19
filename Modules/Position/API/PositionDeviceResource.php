<?php

namespace Modules\Position\API;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PositionDeviceResource extends JsonResource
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
            'position' => $this->position, 
            'device' => $this->device, 
            'date_affectation' => $this->date_affectation
        ];
    }
}
