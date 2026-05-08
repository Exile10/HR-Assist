<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Attachment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid', 'attachable_type', 'attachable_id', 'disk', 'path',
        'original_name', 'mime_type', 'size_bytes', 'sha256',
        'uploaded_by', 'metadata', 'file_discarded',
    ];

    protected function casts(): array
    {
        return [
            'metadata'       => 'array',
            'file_discarded' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (Attachment $a) => $a->uuid ??= (string) Str::uuid());
    }

    public function attachable(): MorphTo { return $this->morphTo(); }
}
