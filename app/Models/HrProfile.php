<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HrProfile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'company_id', 'department_id', 'staff_number', 'job_title',
        'status', 'promoted_from_id', 'appointed_by', 'appointed_at', 'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'appointed_at' => 'datetime',
            'revoked_at'   => 'datetime',
        ];
    }

    public function user(): BelongsTo  { return $this->belongsTo(User::class); }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
}
