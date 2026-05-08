<?php

namespace App\Models;

use App\Support\KenyanNationalId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class WorkExperience extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'employee_id', 'national_id', 'full_name_snapshot',
        'company_id', 'department_id', 'job_title', 'employment_type',
        'start_date', 'end_date', 'responsibilities', 'skills',
        'employment_status', 'supervisor_name', 'supervisor_contact', 'location',
        'salary_currency', 'salary_min', 'salary_max', 'performance_notes',
        'status', 'finalized_at', 'finalized_by', 'integrity_hash',
        'system_created', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date'     => 'date',
            'end_date'       => 'date',
            'finalized_at'   => 'datetime',
            'skills'         => 'array',
            'salary_min'     => 'decimal:2',
            'salary_max'     => 'decimal:2',
            'system_created' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (WorkExperience $w) {
            $w->uuid ??= (string) Str::uuid();
            if ($w->national_id) $w->national_id = KenyanNationalId::normalize($w->national_id);
        });
    }

    public function company(): BelongsTo  { return $this->belongsTo(Company::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function employee(): BelongsTo  { return $this->belongsTo(Employee::class); }
    public function creator(): BelongsTo   { return $this->belongsTo(User::class, 'created_by'); }
    public function termination(): HasOne  { return $this->hasOne(EmploymentTermination::class); }
    public function statuses(): HasMany    { return $this->hasMany(ExperienceStatus::class); }
    public function attachments(): MorphMany { return $this->morphMany(Attachment::class, 'attachable'); }
    public function disputes(): HasMany    { return $this->hasMany(Dispute::class); }

    public function isFinalized(): bool { return $this->status === 'finalized' || $this->status === 'terminated'; }
}
