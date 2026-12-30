<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plotting_windows', function (Blueprint $table): void {
            $table->unsignedSmallInteger('max_internal_per_proker')->nullable()->after('max_prokers');
        });
    }

    public function down(): void
    {
        Schema::table('plotting_windows', function (Blueprint $table): void {
            $table->dropColumn('max_internal_per_proker');
        });
    }
};
