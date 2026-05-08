<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmploymentTermination extends Model
{
    protected $fillable = [
        'work_experience_id', 'termination_date', 'termination_type',
        'reason', 'remarks', 'eligible_for_rehire', 'recorded_by',
        'recorded_at', 'integrity_hash',
    ];

    protected function casts(): array
    {
        return [
            'termination_date'    => 'date',
            'recorded_at'         => 'datetime',
            'eligible_for_rehire' => 'boolean',
        ];
    }

    public function workExperience(): BelongsTo { return $this->belongsTo(WorkExperience::class); }
    public function recorder(): BelongsTo       { return $this->belongsTo(User::class, 'recorded_by'); }
}
