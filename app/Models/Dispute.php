<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Dispute extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid', 'work_experience_id', 'raised_by_user_id', 'subject',
        'description', 'status', 'reviewed_by', 'resolution', 'resolved_at',
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Dispute $d) => $d->uuid ??= (string) Str::uuid());
    }

    public function workExperience(): BelongsTo { return $this->belongsTo(WorkExperience::class); }
    public function raisedBy(): BelongsTo       { return $this->belongsTo(User::class, 'raised_by_user_id'); }
    public function reviewer(): BelongsTo       { return $this->belongsTo(User::class, 'reviewed_by'); }
}
