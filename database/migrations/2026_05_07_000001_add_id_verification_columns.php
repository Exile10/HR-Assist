<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->enum('national_id_status', ['unset', 'pending', 'verified', 'rejected'])
                ->default('unset')->after('national_id')->index();
            $t->timestamp('national_id_verified_at')->nullable()->after('national_id_status');
            $t->text('national_id_rejection_reason')->nullable()->after('national_id_verified_at');
        });

        Schema::table('attachments', function (Blueprint $t) {
            // soft-delete the actual file on disk while keeping the row for audit
            $t->boolean('file_discarded')->default(false)->after('size_bytes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['national_id_status', 'national_id_verified_at', 'national_id_rejection_reason']);
        });
        Schema::table('attachments', function (Blueprint $t) {
            $t->dropColumn('file_discarded');
        });
    }
};
