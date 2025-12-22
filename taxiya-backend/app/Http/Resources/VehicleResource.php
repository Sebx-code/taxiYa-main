<?php


namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'registration_number' => $this->registration_number,
            'type' => $this->type,
            'make' => $this->make,
            'model' => $this->model,
            'year' => $this->year,
            'color' => $this->color,
            'seats' => $this->seats,
            'has_ac' => $this->has_ac,
            'display_name' => $this->display_name,
            'photos' => $this->photo_urls,
            'is_active' => $this->is_active,
            'insurance_valid' => $this->isInsuranceValid(),
            'inspection_valid' => $this->isInspectionValid(),
        ];
    }
}