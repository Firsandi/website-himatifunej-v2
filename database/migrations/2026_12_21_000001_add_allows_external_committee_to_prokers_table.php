<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('prokers', 'allows_external_committee')) {
            Schema::table('prokers', function (Blueprint $table): void {
                $table->boolean('allows_external_committee')->default(false)->after('is_self_plotting_open');
            });

            $prokerIdsWithQuota = DB::table('proker_division_quotas')
                ->where('external_quota', '>', 0)
                ->pluck('proker_id');

            $prokerIdsWithMembers = DB::table('proker_users')
                ->where('assigned_by', 'external')
                ->pluck('proker_id');

            $prokerIds = $prokerIdsWithQuota
                ->merge($prokerIdsWithMembers)
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($prokerIds !== []) {
                DB::table('prokers')
                    ->whereIn('id', $prokerIds)
                    ->update(['allows_external_committee' => true]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('prokers', 'allows_external_committee')) {
            Schema::table('prokers', function (Blueprint $table): void {
                $table->dropColumn('allows_external_committee');
            });
        }
    }
};
