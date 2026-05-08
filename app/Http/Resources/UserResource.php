<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->uuid,
            'email'               => $this->email,
            'first_name'          => $this->first_name,
            'last_name'           => $this->last_name,
            'phone'               => $this->phone,
            'national_id'         => $this->national_id,
            'status'              => $this->status->value,
            'two_factor_enabled'  => $this->hasTwoFactor(),
            'email_verified'      => $this->email_verified_at !== null,
            'roles'               => $this->whenLoaded('roles', fn () =>
                $this->roles->map(fn ($r) => [
                    'slug'       => $r->slug,
                    'name'       => $r->name,
                    'company_id' => $r->pivot->company_id,
                ])
            ),
            'last_login_at'       => $this->last_login_at?->toIso8601String(),
        ];
    }
}
