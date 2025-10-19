<?php

namespace Modules\Pointage\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;



class BadgeRequest extends FormRequest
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
        $badgeId = $this->route('id');
        
        return [
            'rfid' => [
                'required',
                'string',
                'max:50',
                Rule::unique('badges', 'rfid')->ignore($badgeId)
            ],
            'type_id' => 'required|integer|exists:type_badges,id',
            'etat_id' => 'required|integer|exists:etat_badges,id',
            'actif' => 'nullable|boolean',
            'user_id' => 'nullable|integer|exists:users,id',
            'description' => 'nullable|string|max:255',
            'port_ids' => 'nullable|array',
            'port_ids.*' => 'integer|exists:badge_ports,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'rfid.required' => 'Le code RFID est obligatoire.',
            'rfid.unique' => 'Ce code RFID est déjà utilisé.',
            'type_id.required' => 'Le type de badge est obligatoire.',
            'type_id.exists' => 'Le type de badge sélectionné n\'existe pas.',
            'etat_id.required' => 'L\'état du badge est obligatoire.',
            'etat_id.exists' => 'L\'état sélectionné n\'existe pas.',
            'user_id.exists' => 'L\'utilisateur sélectionné n\'existe pas.',
            'port_ids.array' => 'Les ports doivent être fournis sous forme de liste.',
            'port_ids.*.exists' => 'Un ou plusieurs ports sélectionnés n\'existent pas.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'rfid' => 'code RFID',
            'type_id' => 'type de badge',
            'etat_id' => 'état du badge',
            'user_id' => 'utilisateur',
            'description' => 'description',
            'port_ids' => 'ports',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Nettoyer le code RFID
        if ($this->has('rfid')) {
            $this->merge([
                'rfid' => strtoupper(trim($this->rfid))
            ]);
        }

        // Préparer les port_ids
        if ($this->has('port_ids') && is_string($this->port_ids)) {
            $this->merge([
                'port_ids' => json_decode($this->port_ids, true) ?: []
            ]);
        }

        // Définir les valeurs par défaut
        if (!$this->has('actif')) {
            $this->merge(['actif' => false]);
        }
    }
}
