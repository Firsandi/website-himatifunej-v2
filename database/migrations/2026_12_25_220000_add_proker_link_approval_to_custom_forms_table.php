<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_forms', function (Blueprint $table) {
            if (! Schema::hasColumn('custom_forms', 'proker_link_status')) {
                $table->string('proker_link_status', 20)->nullable()->after('proker_id');
            }
            if (! Schema::hasColumn('custom_forms', 'proker_link_note')) {
                $table->text('proker_link_note')->nullable()->after('proker_link_status');
            }
            if (! Schema::hasColumn('custom_forms', 'proker_link_approved_by')) {
                $table->foreignId('proker_link_approved_by')->nullable()->after('proker_link_note')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('custom_forms', 'proker_link_approved_at')) {
                $table->timestamp('proker_link_approved_at')->nullable()->after('proker_link_approved_by');
            }
            if (! Schema::hasColumn('custom_forms', 'pending_proker_timeline')) {
                $table->json('pending_proker_timeline')->nullable()->after('proker_link_approved_at');
            }
        });

        // Backfill existing proker-linked forms as approved so live registration links remain uninterrupted
        DB::table('custom_forms')
            ->whereNotNull('proker_id')
            ->whereNull('proker_link_status')
            ->update(['proker_link_status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('custom_forms', function (Blueprint $table) {
            if (Schema::hasColumn('custom_forms', 'proker_link_approved_by')) {
                $table->dropConstrainedForeignId('proker_link_approved_by');
            }
            foreach (['pending_proker_timeline', 'proker_link_approved_at', 'proker_link_note', 'proker_link_status'] as $col) {
                if (Schema::hasColumn('custom_forms', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
