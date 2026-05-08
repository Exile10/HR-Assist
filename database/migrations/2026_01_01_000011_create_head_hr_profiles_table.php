<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('head_hr_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('appointed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('appointed_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->enum('status', ['active', 'suspended', 'revoked'])->default('active')->index();
            $t->timestamps();
            $t->softDeletes();

            // exactly one active head HR per company is enforced in service layer;
            // schema permits historical records.
            $t->unique(['user_id', 'company_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('head_hr_profiles'); }
};
