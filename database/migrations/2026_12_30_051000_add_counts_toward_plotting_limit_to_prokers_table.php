<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prokers', function (Blueprint $table): void {
            $table->boolean('counts_toward_plotting_limit')->default(true)->after('allows_external_committee');
        });
    }

    public function down(): void
    {
        Schema::table('prokers', function (Blueprint $table): void {
            $table->dropColumn('counts_toward_plotting_limit');
        });
    }
};
