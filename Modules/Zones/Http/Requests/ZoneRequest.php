<?php

namespace Modules\Zones\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ZoneRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'id'=>'required',
            'sub_device_id' => 'required|integer',
            'indice_id' => 'required|integer',
            'label' => 'required|string',
            'category' => 'required|string',
            'interval' => 'required',
            'success' => 'required',
            'failure' => 'required',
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
