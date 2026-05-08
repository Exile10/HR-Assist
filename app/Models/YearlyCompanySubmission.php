<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YearlyCompanySubmission extends Model
{
    protected $fillable = [
        'company_id', 'year', 'submitted_by', 'submitted_at', 'status',
        'reported_employee_count', 'matched_count', 'discrepancy_count',
        'discrepancy_report', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at'       => 'datetime',
            'reviewed_at'        => 'datetime',
            'discrepancy_report' => 'array',
        ];
    }

    public function company(): BelongsTo  { return $this->belongsTo(Company::class); }
    public function submitter(): BelongsTo { return $this->belongsTo(User::class, 'submitted_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
