<?php

namespace Modules\Device\API;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceResource extends JsonResource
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
            'device_serial_id' => $this->with('device_serial'),
            'device_id' => $this->with('device'),
            'mise_en_prod' => $this->mise_en_prod,
            'etat' => $this->device_etat,
            'add_mac' => $this->add_mac,
            'designation' => $this->designation,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,

            //'is_new' => ($this->is_new == 1) ? true : false,
        ];
    }
}
