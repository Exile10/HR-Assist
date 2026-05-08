<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExperienceStatus extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'work_experience_id', 'status', 'changed_by', 'reason', 'ip_address', 'occurred_at',
    ];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function workExperience(): BelongsTo { return $this->belongsTo(WorkExperience::class); }
    public function changer(): BelongsTo        { return $this->belongsTo(User::class, 'changed_by'); }
}
