<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 3rd-party employment-history lookups (e.g. external HR running a CV check
 * against HR Assist via API). Distinct from national_id_verifications which
 * targets the NRB upstream.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('verification_requests', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $t->string('subject_national_id', 32)->index();
            $t->string('subject_full_name', 191)->nullable();
            $t->enum('purpose', ['hiring', 'audit', 'legal', 'self', 'other']);
            $t->enum('status', ['queued', 'processing', 'completed', 'failed'])->index();
            $t->unsignedTinyInteger('verification_score')->nullable(); // 0..100
            $t->json('result_summary')->nullable();
            $t->ipAddress('source_ip')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('verification_requests'); }
};
