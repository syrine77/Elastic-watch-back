<?php

namespace Modules\Pointage\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BadgePortRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $portId = $this->route('id');
        
        return [
            'label' => [
                'required',
                'string',
                'max:100',
                Rule::unique('badge_ports', 'label')->ignore($portId)
            ],
            'assigned' => 'nullable|array',
            'assigned.*' => 'integer|exists:users,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'label.required' => 'Le libellé est obligatoire.',
            'label.unique' => 'Ce libellé est déjà utilisé.',
            'label.max' => 'Le libellé ne peut pas dépasser 100 caractères.',
            'assigned.array' => 'Les responsables doivent être fournis sous forme de liste.',
            'assigned.*.exists' => 'Un ou plusieurs responsables sélectionnés n\'existent pas.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'label' => 'libellé',
            'assigned' => 'responsables',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Nettoyer le libellé
        if ($this->has('label')) {
            $this->merge([
                'label' => trim($this->label)
            ]);
        }

        // Préparer les assigned
        if ($this->has('assigned') && is_string($this->assigned)) {
            $this->merge([
                'assigned' => json_decode($this->assigned, true) ?: []
            ]);
        }
    }
}
