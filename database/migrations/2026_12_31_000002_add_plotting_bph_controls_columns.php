<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prokers', function (Blueprint $table) {
            $table->boolean('allow_first_period_co')->default(false)->after('counts_toward_plotting_limit');
        });

        Schema::table('proker_users', function (Blueprint $table) {
            $table->string('priority_override_reason', 255)->nullable()->after('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::table('proker_users', function (Blueprint $table) {
            $table->dropColumn('priority_override_reason');
        });

        Schema::table('prokers', function (Blueprint $table) {
            $table->dropColumn('allow_first_period_co');
        });
    }
};
