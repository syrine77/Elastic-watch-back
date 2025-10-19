<?php

namespace Modules\Espace\API;


use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EspaceResource extends JsonResource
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
            'site' => $this->site,
            'designation' => $this->designation,
            'plan' => $this->plan,
            'maps' => $this->maps,
            'nature' => $this->nature,
            'positions' => $this->positions

        ];
    }
}
