<?php

namespace Modules\SubDevice\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubDeviceRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'device_id' => 'integer',
            'position_id' => 'integer',
            'name' => 'required|string',
            'nature' => 'required|string',
            'source' => 'required|string',
            'alert_value' => 'nullable|string',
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
