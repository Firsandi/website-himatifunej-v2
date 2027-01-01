<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plotting_windows', function (Blueprint $table): void {
            if (! Schema::hasColumn('plotting_windows', 'announcement_target_at')) {
                $table->timestamp('announcement_target_at')->nullable()->after('ends_at');
            }

            if (! Schema::hasColumn('plotting_windows', 'opened_at')) {
                $table->timestamp('opened_at')->nullable()->after('is_open');
            }

            if (! Schema::hasColumn('plotting_windows', 'announced_notified_at')) {
                $table->timestamp('announced_notified_at')->nullable()->after('finalized_by');
            }
        });

        // Backfill opened_at for windows that are already open or finalized so they do not misread as Belum dibuka.
        DB::table('plotting_windows')
            ->whereNull('opened_at')
            ->where(function ($q): void {
                $q->where('is_open', true)
                    ->orWhere('is_finalized', true);
            })
            ->update([
                'opened_at' => DB::raw('COALESCE(starts_at, updated_at, created_at)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('plotting_windows', function (Blueprint $table): void {
            foreach (['announced_notified_at', 'opened_at', 'announcement_target_at'] as $column) {
                if (Schema::hasColumn('plotting_windows', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
