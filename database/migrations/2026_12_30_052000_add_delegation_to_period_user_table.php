<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('period_user', function (Blueprint $table): void {
            $table->string('delegation', 255)->nullable()->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('period_user', function (Blueprint $table): void {
            $table->dropColumn('delegation');
        });
    }
};
