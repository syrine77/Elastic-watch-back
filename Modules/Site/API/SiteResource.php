<?php

namespace Modules\Site\API;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SiteResource extends JsonResource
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
            'designation' => $this->designation,  
            'customer' => $this->customer,
            'country' => $this->country,
            'region' => $this->region,
            'espaces' => $this->espaces
        ];
    }
}
