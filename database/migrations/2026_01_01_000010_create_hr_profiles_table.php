<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hr_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $t->string('staff_number', 64)->nullable();
            $t->string('job_title', 128)->nullable();
            $t->enum('status', ['active', 'suspended', 'revoked'])->default('active')->index();
            $t->foreignId('promoted_from_id')->nullable()->constrained('hr_profiles')->nullOnDelete();
            $t->foreignId('appointed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('appointed_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
            $t->softDeletes();

            $t->unique(['user_id', 'company_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('hr_profiles'); }
};
