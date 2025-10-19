<?php

namespace Modules\Pointage\API;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PointageBadgeSuspectResource extends JsonResource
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
            'user_id'=>$this->user_id,
            'date'=>$this->date,
            'sens'=>$this->sens,

        ];
    }
}
