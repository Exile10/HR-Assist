<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bridge between an `employees` row (keyed by national_id) and an optional
 * registered `users` account that has claimed it.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('employee_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $t->timestamp('claimed_at')->useCurrent();
            $t->enum('claim_status', ['pending', 'verified', 'rejected'])->default('pending')->index();
            $t->ipAddress('claim_ip')->nullable();
            $t->json('claim_evidence')->nullable();
            $t->timestamps();

            $t->unique(['employee_id', 'user_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('employee_profiles'); }
};
