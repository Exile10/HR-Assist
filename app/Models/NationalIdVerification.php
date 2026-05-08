<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NationalIdVerification extends Model
{
    protected $fillable = [
        'national_id', 'employee_id', 'requested_by', 'status',
        'request_payload', 'response_payload', 'provider',
        'http_status', 'response_ms', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'request_payload'  => 'array',
            'response_payload' => 'array',
            'verified_at'      => 'datetime',
        ];
    }

    public function employee(): BelongsTo  { return $this->belongsTo(Employee::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
}
