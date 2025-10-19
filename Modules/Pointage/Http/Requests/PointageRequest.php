<?php

namespace Modules\Pointage\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PointageRequest extends FormRequest
{

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */


    public function rules(): array
    {
        return [
            'date' => 'required',
            'sens' => 'required',
            'port' => 'required',
            'description' => 'required',
            'badge_id' => 'required',
            'user_id' => 'required',

        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => ' Le champ date est requis',
            'sens.required' => 'Le champ sens est requis',
            'port.required' => 'Le champ port est requis',
            'description.required' => 'Le champ description est requis',
            'badge_id.required' => 'Le champ badge_id est requis',
            'user_id.required' => 'Le user_id port est requis',

        ];
    }

    public function attributes(): array
    {
        return [
            'date' => 'Date',
            'sens' => 'Sens',
            'port' => 'Port',
            'description' => 'Description',
            'badge_id' => 'Badge_id',
            'user_id' => 'user_id'
        ];
    }


}
