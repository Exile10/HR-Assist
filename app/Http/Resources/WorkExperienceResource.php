<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkExperienceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->uuid,
            'national_id'        => $this->national_id,
            'full_name'          => $this->full_name_snapshot,
            'company'            => $this->whenLoaded('company', fn () => [
                'id'   => $this->company->uuid,
                'name' => $this->company->legal_name,
            ]),
            'department'         => $this->whenLoaded('department', fn () => $this->department?->name),
            'job_title'          => $this->job_title,
            'employment_type'    => $this->employment_type,
            'start_date'         => $this->start_date?->toDateString(),
            'end_date'           => $this->end_date?->toDateString(),
            'employment_status'  => $this->employment_status,
            'status'             => $this->status,
            'supervisor_name'    => $this->supervisor_name,
            'location'           => $this->location,
            'integrity_hash'     => $this->integrity_hash,
            'finalized_at'       => $this->finalized_at?->toIso8601String(),
            'termination'        => $this->whenLoaded('termination', fn () => $this->termination ? [
                'date'   => $this->termination->termination_date?->toDateString(),
                'type'   => $this->termination->termination_type,
                'reason' => $this->termination->reason,
            ] : null),
        ];
    }
}
