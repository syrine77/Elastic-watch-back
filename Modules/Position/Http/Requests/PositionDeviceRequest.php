<?php

namespace Modules\Position\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PositionDeviceRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'position_id' => 'required|integer',
            'device_id' => 'required|integer',
            'date_affectation' => 'date'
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
