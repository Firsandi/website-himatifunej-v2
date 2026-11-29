<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('elections', function (Blueprint $table): void {
            $table->dateTime('announcement_at')->nullable()->after('voting_end_at');
            $table->dateTime('announcement_end_at')->nullable()->after('announcement_at');
            $table->boolean('show_results_publicly')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('elections', function (Blueprint $table): void {
            $table->dropColumn(['announcement_at', 'announcement_end_at', 'show_results_publicly']);
        });
    }
};
