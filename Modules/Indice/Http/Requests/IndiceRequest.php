<?php

namespace Modules\Indice\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndiceRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $rules = [
            'designation' => 'required|string',
            'symbole' => 'nullable|string|max:45',
            'valeur' => 'required|integer',
            'component' => 'required|string',
            'isAi' => 'required|boolean',
        ];

        if ($this->isMethod('put')) {
            $rules['designation'] = 'required|string|max:45|unique:indice,designation,' . $this->route('id');
        }

        // if ($this->isMethod('post')) {
        //     // Rules for creating a new record
        //     $rules['code'] = 'required|string|max:45|unique:indice';
        // }

        return $rules;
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
