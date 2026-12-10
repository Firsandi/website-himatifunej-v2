<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proker_jobdesks', function (Blueprint $table): void {
            $table->string('section', 120)->nullable()->after('proker_division_id');
        });
    }

    public function down(): void
    {
        Schema::table('proker_jobdesks', function (Blueprint $table): void {
            $table->dropColumn('section');
        });
    }
};
