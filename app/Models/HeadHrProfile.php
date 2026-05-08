<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HeadHrProfile extends Model
{
    use SoftDeletes;

    protected $table = 'head_hr_profiles';

    protected $fillable = [
        'user_id', 'company_id', 'appointed_by', 'appointed_at', 'revoked_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'appointed_at' => 'datetime',
            'revoked_at'   => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
}
