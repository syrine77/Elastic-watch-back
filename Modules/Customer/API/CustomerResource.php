<?php

namespace Modules\Customer\API;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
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
            //'is_new' => ($this->is_new == 1) ? true : false,
        ];
    }
}
