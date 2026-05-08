<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'legal_name', 'trading_name', 'registration_number', 'tax_id',
        'industry', 'country', 'city', 'address', 'contact_email', 'contact_phone',
        'website', 'logo_path', 'status', 'verified_at', 'verified_by_user_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'date',
            'metadata'    => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (Company $c) => $c->uuid ??= (string) Str::uuid());
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function hrProfiles(): HasMany
    {
        return $this->hasMany(HrProfile::class);
    }

    public function headHrProfiles(): HasMany
    {
        return $this->hasMany(HeadHrProfile::class);
    }
}
