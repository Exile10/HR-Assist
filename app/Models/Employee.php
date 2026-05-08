<?php

namespace App\Models;

use App\Support\KenyanNationalId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'national_id', 'first_name', 'middle_name', 'last_name',
        'date_of_birth', 'gender', 'country_of_birth',
        'verification_status', 'verified_at', 'canonical_payload',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth'      => 'date',
            'verified_at'        => 'datetime',
            'canonical_payload'  => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Employee $e) {
            $e->uuid ??= (string) Str::uuid();
            if ($e->national_id) {
                $e->national_id = KenyanNationalId::normalize($e->national_id);
            }
        });

        static::saving(function (Employee $e) {
            if ($e->isDirty('national_id') && $e->national_id) {
                $e->national_id = KenyanNationalId::normalize($e->national_id);
            }
        });
    }

    public function profile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    public function workExperiences(): HasMany
    {
        return $this->hasMany(WorkExperience::class);
    }
}
