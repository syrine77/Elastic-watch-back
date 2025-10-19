<?php

namespace Modules\Espace\API;


use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NatureResource extends JsonResource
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
            'type' => $this->type
        ];
    }
}
