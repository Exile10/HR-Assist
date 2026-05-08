<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeProfile extends Model
{
    protected $fillable = [
        'employee_id', 'user_id', 'claimed_at', 'claim_status', 'claim_ip', 'claim_evidence',
    ];

    protected function casts(): array
    {
        return [
            'claimed_at'     => 'datetime',
            'claim_evidence' => 'array',
        ];
    }

    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
