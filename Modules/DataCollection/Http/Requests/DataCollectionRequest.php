<?php

namespace Modules\DataCollection\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;

class DataCollectionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'device_id' =>'numeric',
            'device_serial_number' => 'string|max:255',
            'ip' => 'string|max:255',
            'date_event' => 'date',
            'indice_id' => 'string|max:255',
            'capteur_id' => 'string|max:255',
            'position_id' => 'string|max:255',
            'valeur' => 'string|max:255',
            'image' => 'max:5120|mimetypes:jpeg,jpg,png,gif',
            'video' => 'file|mimetypes:video/mp4'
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
