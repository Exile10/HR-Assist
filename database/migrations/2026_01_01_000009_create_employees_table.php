<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employees are the canonical "person" in the system, keyed by national_id.
 * They exist independently of user accounts. A user account may be linked
 * later via employee_profiles.user_id.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('national_id', 32)->unique();
            $t->string('first_name', 96);
            $t->string('middle_name', 96)->nullable();
            $t->string('last_name', 96);
            $t->date('date_of_birth')->nullable();
            $t->enum('gender', ['male', 'female', 'other', 'undisclosed'])->nullable();
            $t->string('country_of_birth', 2)->nullable();
            $t->enum('verification_status', ['unverified', 'pending', 'verified', 'failed'])->default('unverified')->index();
            $t->timestamp('verified_at')->nullable();
            $t->json('canonical_payload')->nullable(); // last NRB payload snapshot
            $t->timestamps();
            $t->softDeletes();

            $t->index(['last_name', 'first_name']);
        });
    }
    public function down(): void { Schema::dropIfExists('employees'); }
};
