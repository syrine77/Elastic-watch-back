<?php

namespace Modules\Notification\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class NotificationResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => (int) $this->id,
            'title' => $this->title,
            'body' => $this->body,
            'device_id' => (int) $this->device_id,
            'user_id' => (int) $this->user_id,
            'system_error_id' => $this->system_error_id,
            'data_collection_id' => (int) $this->data_collection_id,
            'is_read' => (int) $this->is_read,
            'created_at' => Carbon::parse($this->created_at)->timezone('Africa/Tunis')->toDateTimeString(),
            'updated_at' => Carbon::parse($this->updated_at)->timezone('Africa/Tunis')->toDateTimeString(),

            // Device relation (safe)
            'device' => $this->whenLoaded('device', function () {
                return [
                    'id' => (int) $this->device->id,
                    'designation' => $this->device->designation,
                    'type' => $this->device->type,
                ];
            }),

            // DataCollection relation (safe)
            'data_collection' => $this->whenLoaded('dataCollection', function () {
                return $this->dataCollection ? [
                    'id' => (int) $this->dataCollection->id,
                    'image' => $this->dataCollection->image,
                ] : null;
            }),
        ];
    }
}
