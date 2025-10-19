<?php

namespace Modules\DeviceSerialHasIndex\API;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceSerialHasIndexResource extends JsonResource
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
             'device_serial_id' => $this->device_serial_id,
            'indice_id' => $this->indice_id,
            'designation'=> $this->designation,
            'symbole'=> $this->symbole,
            'created_at' => $this->created_at,
            'updated_at' =>$this->updated_at,
            'created_by' => $this->created_by,
            'updated_by' =>$this->updated_by,
        ];
    }
}
