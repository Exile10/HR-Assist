<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->uuid,
            'legal_name'          => $this->legal_name,
            'trading_name'        => $this->trading_name,
            'registration_number' => $this->registration_number,
            'industry'            => $this->industry,
            'country'             => $this->country,
            'city'                => $this->city,
            'contact_email'       => $this->contact_email,
            'contact_phone'       => $this->contact_phone,
            'website'             => $this->website,
            'status'              => $this->status,
            'verified_at'         => optional($this->verified_at)->toDateString(),
            'created_at'          => $this->created_at?->toIso8601String(),
        ];
    }
}
