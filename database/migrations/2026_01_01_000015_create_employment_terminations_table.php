<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employment_terminations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('work_experience_id')->unique()
                ->constrained('work_experiences')->cascadeOnDelete();
            $t->date('termination_date');
            $t->enum('termination_type', [
                'resignation', 'dismissal_for_cause', 'redundancy',
                'retirement', 'end_of_contract', 'mutual_agreement',
                'death', 'other'
            ]);
            $t->text('reason');
            $t->text('remarks')->nullable();
            $t->boolean('eligible_for_rehire')->nullable();
            $t->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('recorded_at')->useCurrent();
            $t->char('integrity_hash', 64)->nullable();
            $t->timestamps();

            $t->index(['termination_date']);
            $t->index(['termination_type']);
        });
    }
    public function down(): void { Schema::dropIfExists('employment_terminations'); }
};
