<?php

namespace Modules\Pointage\API;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PortResource extends JsonResource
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
            'code'=>$this->code,
            'label'=>$this->label

        ];
    }
}
