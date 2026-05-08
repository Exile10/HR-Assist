<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('role_user', function (Blueprint $t) {
            // Surrogate PK so we can have a nullable company_id (MySQL refuses
            // NULLs in primary keys). Uniqueness of the role-user-company
            // triple is still enforced via a compound unique index.
            $t->id();
            $t->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->timestamp('assigned_at')->useCurrent();
            $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();

            $t->unique(['role_id', 'user_id', 'company_id'], 'role_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
    }
};
