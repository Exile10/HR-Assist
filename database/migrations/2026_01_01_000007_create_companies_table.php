<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('legal_name', 191);
            $t->string('trading_name', 191)->nullable();
            $t->string('registration_number', 64)->unique();
            $t->string('tax_id', 64)->nullable()->unique();
            $t->string('industry', 128)->nullable();
            $t->string('country', 2)->default('KE');
            $t->string('city', 128)->nullable();
            $t->string('address')->nullable();
            $t->string('contact_email', 191)->nullable();
            $t->string('contact_phone', 32)->nullable();
            $t->string('website', 191)->nullable();
            $t->string('logo_path')->nullable();
            $t->enum('status', ['active', 'pending', 'suspended', 'deactivated'])->default('pending')->index();
            $t->date('verified_at')->nullable();
            $t->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->json('metadata')->nullable();
            $t->timestamps();
            $t->softDeletes();

            $t->index(['legal_name']);
            $t->index(['country', 'status']);
        });
    }

    public function down(): void { Schema::dropIfExists('companies'); }
};
