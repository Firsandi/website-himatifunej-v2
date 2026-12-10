<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prokers', function (Blueprint $table) {
            $table->boolean('is_self_plotting_open')->default(true)->after('status');
            $table->unsignedSmallInteger('allowed_year_entry')->nullable()->after('is_self_plotting_open');
        });
    }

    public function down(): void
    {
        Schema::table('prokers', function (Blueprint $table) {
            $table->dropColumn(['is_self_plotting_open', 'allowed_year_entry']);
        });
    }
};
