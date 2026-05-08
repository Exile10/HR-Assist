<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('disputes', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('work_experience_id')->constrained('work_experiences')->cascadeOnDelete();
            $t->foreignId('raised_by_user_id')->constrained('users')->restrictOnDelete();
            $t->string('subject', 191);
            $t->text('description');
            $t->enum('status', ['open', 'under_review', 'upheld', 'rejected', 'withdrawn'])->index();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('resolution')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
    }
    public function down(): void { Schema::dropIfExists('disputes'); }
};
