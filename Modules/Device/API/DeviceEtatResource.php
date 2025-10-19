<?php

namespace Modules\Device\API;


use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceEtatResource extends JsonResource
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
            'designation' => $this->designation
        ];
    }
}
