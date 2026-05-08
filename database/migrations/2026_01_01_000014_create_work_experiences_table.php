<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Core record of the system. Immutable once status = finalized; only an
 * employment_terminations row may be appended afterwards.
 *
 * national_id is denormalized here for fast lookups even when an employees
 * row hasn't been resolved yet (e.g. NRB API down).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('work_experiences', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();

            $t->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->string('national_id', 32)->index();
            $t->string('full_name_snapshot', 191);

            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();

            $t->string('job_title', 191);
            $t->enum('employment_type', [
                'full_time', 'part_time', 'contract', 'internship',
                'temporary', 'consultant', 'volunteer'
            ]);
            $t->date('start_date');
            $t->date('end_date')->nullable();

            $t->text('responsibilities')->nullable();
            $t->json('skills')->nullable();
            $t->enum('employment_status', ['active', 'on_leave', 'ended'])->default('active');
            $t->string('supervisor_name', 191)->nullable();
            $t->string('supervisor_contact', 191)->nullable();
            $t->string('location', 191)->nullable();

            // optional
            $t->string('salary_currency', 3)->nullable();
            $t->decimal('salary_min', 14, 2)->nullable();
            $t->decimal('salary_max', 14, 2)->nullable();
            $t->text('performance_notes')->nullable();

            $t->enum('status', ['draft', 'finalized', 'terminated', 'disputed', 'flagged'])
                ->default('draft')->index();
            $t->timestamp('finalized_at')->nullable();
            $t->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();

            // audit hash – row contents at finalization, used in audit chain
            $t->char('integrity_hash', 64)->nullable();

            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->softDeletes();

            $t->index(['company_id', 'status']);
            $t->index(['national_id', 'start_date']);
            $t->index(['employee_id', 'start_date']);
        });

        // FK from experience_statuses -> work_experiences (added now to avoid cycle).
        Schema::table('experience_statuses', function (Blueprint $t) {
            $t->foreign('work_experience_id')
              ->references('id')->on('work_experiences')
              ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('experience_statuses', function (Blueprint $t) {
            $t->dropForeign(['work_experience_id']);
        });
        Schema::dropIfExists('work_experiences');
    }
};
