<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('national_id_verifications', function (Blueprint $t) {
            $t->id();
            $t->string('national_id', 32)->index();
            $t->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->enum('status', ['pending', 'success', 'mismatch', 'not_found', 'error'])->index();
            $t->json('request_payload')->nullable();
            $t->json('response_payload')->nullable();
            $t->string('provider', 64)->default('NRB');
            $t->unsignedSmallInteger('http_status')->nullable();
            $t->unsignedInteger('response_ms')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('national_id_verifications'); }
};
