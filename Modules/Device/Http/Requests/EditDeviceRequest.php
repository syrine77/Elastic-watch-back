<?php

namespace Modules\Device\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EditDeviceRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'id' => 'required|integer',
            'device_serial_id' => 'required|integer',
            'etat_id' => 'required|integer',
            'mise_en_prod' => 'required|date',
            'add_mac' => 'string|max:200',
            'designation' => 'string|max:200',
            'type' => 'string',
            'key' => 'string',
            'timer' => 'nullable|integer',
            'unite_timer' => 'nullable|string',
            'frequence' => 'nullable|integer',
            'parent_id' => 'integer|nullable',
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
