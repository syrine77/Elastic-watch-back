<?php

namespace Modules\Device\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeviceRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'designation' => 'required|string|max:200',
            'type' => 'required|string',
            'device_serial_id' => 'required|integer',
            'mise_en_prod' => 'required|date',
            'parent_id' => 'integer',
            'add_mac' => 'string|max:200',
            'key' => 'string|nullable',
            'timer' => 'integer',
            'unite_timer' => 'string',
            'frequence' => 'integer',
            'support_alive' => 'sometimes|boolean',
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }
}
