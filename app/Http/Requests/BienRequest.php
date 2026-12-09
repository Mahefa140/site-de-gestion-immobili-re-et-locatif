<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BienRequest extends FormRequest
{
    /** L'autorisation (propriété du bien) est vérifiée par la Policy dans le contrôleur. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titre'          => ['required', 'string', 'max:255'],
            'categorie_id'   => ['required', 'integer', Rule::exists('categories_biens', 'id')->where('est_active', true)],
            'ville_id'       => ['required', 'integer', Rule::exists('villes', 'id')->where('est_active', true)],
            'quartier'       => ['nullable', 'string', 'max:150'],
            'adresse'        => ['nullable', 'string', 'max:255'],
            'description'    => ['nullable', 'string', 'max:5000'],
            'surface_m2'     => ['nullable', 'numeric', 'min:1', 'max:100000'],
            'nb_pieces'      => ['nullable', 'integer', 'min:0', 'max:100'],
            'nb_chambres'    => ['nullable', 'integer', 'min:0', 'max:100'],
            'nb_salles_bain' => ['nullable', 'integer', 'min:0', 'max:100'],
            'est_meuble'     => ['boolean'],
            'loyer'          => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'charges'        => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'depot_garantie' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'devise'         => ['required', Rule::in(['MGA', 'EUR', 'USD'])],
            'periodicite'    => ['required', Rule::in(['mensuelle', 'trimestrielle', 'semestrielle', 'annuelle'])],
            'conditions'     => ['nullable', 'string', 'max:3000'],
            'disponible_le'  => ['nullable', 'date'],
            'equipements'    => ['nullable', 'array', 'max:50'],
            'equipements.*'  => ['integer', 'distinct', 'exists:equipements,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Ce champ est obligatoire.',
            'numeric'  => 'Saisissez un nombre valide.',
            'integer'  => 'Saisissez un nombre entier.',
            'max'      => 'La valeur saisie est trop grande ou trop longue.',
            'min'      => 'La valeur saisie est trop petite.',
            'exists'   => 'Choix invalide.',
            'in'       => 'Choix invalide.',
        ];
    }

    /** Charges et dépôt vides valent 0 : colonnes non nulles, valeur remplacée AVANT la validation. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'charges'        => $this->input('charges') ?: 0,
            'depot_garantie' => $this->input('depot_garantie') ?: 0,
        ]);
    }
}
