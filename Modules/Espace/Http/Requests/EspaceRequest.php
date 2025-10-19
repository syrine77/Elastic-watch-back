<?php

namespace Modules\Espace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EspaceRequest extends FormRequest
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
            'site_id' => 'required|integer',
            'nature_id' => 'required|integer',
            'plan' => 'nullable',
            'maps' => 'nullable|string',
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
