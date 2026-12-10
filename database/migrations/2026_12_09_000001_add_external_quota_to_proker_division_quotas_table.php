<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('proker_division_quotas', 'external_quota')) {
            Schema::table('proker_division_quotas', function (Blueprint $table): void {
                $table->unsignedInteger('external_quota')->default(0)->after('quota');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('proker_division_quotas', 'external_quota')) {
            Schema::table('proker_division_quotas', function (Blueprint $table): void {
                $table->dropColumn('external_quota');
            });
        }
    }
};
