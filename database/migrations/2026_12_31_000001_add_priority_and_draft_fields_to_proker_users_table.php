<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proker_users', function (Blueprint $table) {
            $table->unsignedTinyInteger('priority')->nullable()->after('assigned_by');
            $table->boolean('wants_co')->default(false)->after('priority');
            $table->timestamp('submitted_at')->nullable()->after('wants_co');
        });

        // Backfill existing self-applied submissions so legacy records remain "Terkirim" (never downgraded to Draft)
        DB::table('proker_users')
            ->where('status', 'diajukan')
            ->where('assigned_by', 'self')
            ->whereNull('submitted_at')
            ->update([
                'submitted_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('proker_users', function (Blueprint $table) {
            $table->dropColumn(['priority', 'wants_co', 'submitted_at']);
        });
    }
};
