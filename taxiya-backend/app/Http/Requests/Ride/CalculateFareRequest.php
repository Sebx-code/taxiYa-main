<?php


namespace App\Http\Requests\Ride;

use Illuminate\Foundation\Http\FormRequest;

class CalculateFareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vehicle_type' => 'required|in:standard,comfort,vip,family',
            'pickup_lat' => 'required|numeric|between:-90,90',
            'pickup_lng' => 'required|numeric|between:-180,180',
            'destination_lat' => 'required|numeric|between:-90,90',
            'destination_lng' => 'required|numeric|between:-180,180',
            'promo_code' => 'nullable|string|exists:promo_codes,code',
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_type.required' => 'Le type de véhicule est obligatoire',
            'vehicle_type.in' => 'Type de véhicule invalide',
            'pickup_lat.required' => 'Coordonnées de départ requises',
            'destination_lat.required' => 'Coordonnées de destination requises',
        ];
    }
}