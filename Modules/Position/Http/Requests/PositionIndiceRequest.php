<?php

namespace Modules\Position\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PositionIndiceRequest extends FormRequest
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
            'indice_id' => 'required|integer',
            // 'min_val' => 'string|max:45',
            // 'max_val' => 'string|max:45',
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
