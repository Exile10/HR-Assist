<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marks a work_experience as system-created (e.g. the auto-generated draft
 * created when a Head HR is appointed). System-created drafts are exempt
 * from the "HR cannot record their own experience" rule, since the system
 * — not the HR themselves — created the row.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('work_experiences', function (Blueprint $t) {
            $t->boolean('system_created')->default(false)->after('integrity_hash')->index();
        });
    }
    public function down(): void
    {
        Schema::table('work_experiences', function (Blueprint $t) {
            $t->dropColumn('system_created');
        });
    }
};
