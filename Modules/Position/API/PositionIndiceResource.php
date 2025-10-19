<?php

namespace Modules\Position\API;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PositionIndiceResource extends JsonResource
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
            'indice' => $this->indice, 
            'min_val' => $this->min_val,
            'max_val' => $this->max_val
        ];
    }
}
