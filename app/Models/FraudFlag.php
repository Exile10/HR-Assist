<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class FraudFlag extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid', 'subject_type', 'subject_id', 'raised_by', 'rule_code',
        'severity', 'status', 'description', 'evidence',
        'assigned_to', 'resolved_by', 'resolved_at', 'resolution_notes',
    ];

    protected function casts(): array
    {
        return ['evidence' => 'array', 'resolved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (FraudFlag $f) => $f->uuid ??= (string) Str::uuid());
    }

    public function subject(): MorphTo  { return $this->morphTo(); }
    public function raiser(): BelongsTo { return $this->belongsTo(User::class, 'raised_by'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function resolver(): BelongsTo { return $this->belongsTo(User::class, 'resolved_by'); }
}
