<?php


namespace App\Http\Requests\Ride;

use Illuminate\Foundation\Http\FormRequest;

class CreateRideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pickup_address' => 'required|string',
            'pickup_lat' => 'required|numeric|between:-90,90',
            'pickup_lng' => 'required|numeric|between:-180,180',
            'pickup_details' => 'nullable|string',
            'destination_address' => 'required|string',
            'destination_lat' => 'required|numeric|between:-90,90',
            'destination_lng' => 'required|numeric|between:-180,180',
            'destination_details' => 'nullable|string',
            'stops' => 'nullable|array',
            'stops.*.address' => 'required_with:stops|string',
            'stops.*.lat' => 'required_with:stops|numeric',
            'stops.*.lng' => 'required_with:stops|numeric',
            'vehicle_type' => 'required|in:standard,comfort,vip,family',
            'passengers' => 'nullable|integer|min:1|max:7',
            'luggage' => 'nullable|integer|min:0|max:10',
            'payment_method' => 'required|in:cash,mtn_momo,orange_money,card',
            'scheduled_at' => 'nullable|date|after:now',
            'special_requests' => 'nullable|array',
            'notes' => 'nullable|string|max:500',
            'promo_code' => 'nullable|string|exists:promo_codes,code',
        ];
    }

    public function messages(): array
    {
        return [
            'pickup_address.required' => 'L\'adresse de départ est obligatoire',
            'destination_address.required' => 'L\'adresse de destination est obligatoire',
            'vehicle_type.required' => 'Le type de véhicule est obligatoire',
            'payment_method.required' => 'Le mode de paiement est obligatoire',
            'scheduled_at.after' => 'La date de programmation doit être dans le futur',
        ];
    }
}