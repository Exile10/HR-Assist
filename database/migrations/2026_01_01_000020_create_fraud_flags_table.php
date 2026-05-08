<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('fraud_flags', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->morphs('subject'); // work_experience, employee, company, hr_profile
            $t->foreignId('raised_by')->nullable()->constrained('users')->nullOnDelete(); // null => system
            $t->string('rule_code', 64)->index();
            $t->enum('severity', ['low', 'medium', 'high', 'critical'])->index();
            $t->enum('status', ['open', 'investigating', 'confirmed', 'dismissed'])->default('open')->index();
            $t->text('description');
            $t->json('evidence')->nullable();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('resolved_at')->nullable();
            $t->text('resolution_notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
    }
    public function down(): void { Schema::dropIfExists('fraud_flags'); }
};
