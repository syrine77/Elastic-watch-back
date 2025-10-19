<?php

namespace Modules\Position\API;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Indice\API\IndiceResource;

class PositionResource extends JsonResource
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
            'pos_x' => $this->pos_x, 
            'pos_y' => $this->pos_y, 
            'designation' => $this->designation, 
            'espace' => $this->espace,
           // 'indices' => IndiceResource::collection($this->whenLoaded('indices')),
             'indices' => $this->indices,
             'devices' => $this->devices,
            //'indices' => new PositionIndiceResource($this->whenLoaded('indices')),
            'min_val' => $this->whenPivotLoaded('position_has_indice', function () {
                 return $this->pivot->min_val;
            }),
            // 'indices' => $this->whenPivotLoaded('position_has_indice', function() {
            //     return new PositionIndiceResource($this->pivot);
            // })
        ];
    }
}
