<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('yearly_company_submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->unsignedSmallInteger('year');
            $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('submitted_at')->nullable();
            $t->enum('status', ['pending', 'submitted', 'reviewed', 'discrepant', 'cleared'])->index();
            $t->unsignedInteger('reported_employee_count')->default(0);
            $t->unsignedInteger('matched_count')->default(0);
            $t->unsignedInteger('discrepancy_count')->default(0);
            $t->json('discrepancy_report')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();

            $t->unique(['company_id', 'year']);
        });
    }
    public function down(): void { Schema::dropIfExists('yearly_company_submissions'); }
};
