<?php

namespace Modules\Position\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PositionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'pos_x' => 'string|max:200',
            'pos_y' => 'string|max:200',
            'designation' => 'string',
            'espace_id' => 'required|integer',
            'indices' => 'array',
            'devices' => 'array',
            'camera' => 'boolean|nullable',
            'size' => 'string|nullable',
            'icon' => 'string|nullable',
            'rotation' => 'string|nullable',
            'color' => 'string|nullable',
            'ip' => '',
            'rtsp' => 'nullable|string',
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
