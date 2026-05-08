<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class VerificationRequest extends Model
{
    protected $fillable = [
        'uuid', 'requested_by', 'company_id', 'subject_national_id',
        'subject_full_name', 'purpose', 'status', 'verification_score',
        'result_summary', 'source_ip', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['result_summary' => 'array', 'completed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (VerificationRequest $v) => $v->uuid ??= (string) Str::uuid());
    }

    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function company(): BelongsTo   { return $this->belongsTo(Company::class); }
}
