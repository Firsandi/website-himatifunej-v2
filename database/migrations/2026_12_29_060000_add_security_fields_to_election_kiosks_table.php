<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('election_kiosks', function (Blueprint $table): void {
            $table->string('access_token', 64)->nullable()->unique()->after('pairing_pin');
            $table->timestamp('tamper_alert_at')->nullable()->after('last_voted_at');
            $table->string('tamper_reason', 120)->nullable()->after('tamper_alert_at');
            $table->unsignedInteger('tamper_count')->default(0)->after('tamper_reason');
        });

        DB::table('election_kiosks')
            ->whereNull('access_token')
            ->orderBy('id')
            ->get(['id'])
            ->each(function (object $row): void {
                DB::table('election_kiosks')
                    ->where('id', $row->id)
                    ->update(['access_token' => Str::random(48)]);
            });
    }

    public function down(): void
    {
        Schema::table('election_kiosks', function (Blueprint $table): void {
            $table->dropUnique(['access_token']);
            $table->dropColumn(['access_token', 'tamper_alert_at', 'tamper_reason', 'tamper_count']);
        });
    }
};
