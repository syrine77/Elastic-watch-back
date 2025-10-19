<?php
// AffectationBadgeRequest.php

namespace Modules\Pointage\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AffectationBadgeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Gérer les autorisations via middleware ou policies
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $rules = [
            'badge_id' => [
                'required',
                'integer',
                'exists:badges,id',
                // Vérifier que le badge n'est pas déjà affecté
                Rule::unique('affectation_badges', 'badge_id')
                    ->whereNull('date_fin_affectation')
                    ->ignore($this->route('id'))
            ],
            'date_affectation' => 'nullable|date',
            'date_fin_affectation' => 'nullable|date|after:date_affectation',
            'commentaire' => 'nullable|string|max:500',
            'port_ids' => 'nullable|array',
            'port_ids.*' => 'integer|exists:badge_ports,id',
        ];

        // Validation conditionnelle : soit user_id soit description
        if ($this->filled('user_id')) {
            $rules['user_id'] = [
                'required',
                'integer',
                'exists:users,id'
            ];
            $rules['description'] = 'nullable|string|max:255';
        } else {
            $rules['user_id'] = 'nullable|integer|exists:users,id';
            $rules['description'] = 'required|string|max:255';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'badge_id.required' => 'Le badge est obligatoire.',
            'badge_id.exists' => 'Le badge sélectionné n\'existe pas.',
            'badge_id.unique' => 'Ce badge est déjà affecté à un utilisateur.',
            'user_id.exists' => 'L\'utilisateur sélectionné n\'existe pas.',
            'description.required' => 'La description est obligatoire pour les affectations externes.',
            'date_fin_affectation.after' => 'La date de fin doit être postérieure à la date d\'affectation.',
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
            'badge_id' => 'badge',
            'user_id' => 'utilisateur',
            'description' => 'description',
            'date_affectation' => 'date d\'affectation',
            'date_fin_affectation' => 'date de fin d\'affectation',
            'commentaire' => 'commentaire',
            'port_ids' => 'ports',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Nettoyer et préparer les données
        if ($this->has('port_ids') && is_string($this->port_ids)) {
            $this->merge([
                'port_ids' => json_decode($this->port_ids, true) ?: []
            ]);
        }

        // Définir la date d'affectation par défaut
        if (!$this->has('date_affectation')) {
            $this->merge([
                'date_affectation' => now()->toISOString()
            ]);
        }
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Validation personnalisée : au moins user_id ou description
            if (!$this->filled('user_id') && !$this->filled('description')) {
                $validator->errors()->add(
                    'user_id',
                    'Vous devez spécifier soit un utilisateur soit une description.'
                );
            }

            // Vérifier que le badge existe et n'est pas déjà affecté
            if ($this->filled('badge_id')) {
                $badge = \Modules\Pointage\Entities\Badge::find($this->badge_id);
                if ($badge && $badge->affectedTo && $this->getMethod() === 'POST') {
                    $validator->errors()->add(
                        'badge_id',
                        'Ce badge est déjà affecté.'
                    );
                }
            }
        });
    }
}