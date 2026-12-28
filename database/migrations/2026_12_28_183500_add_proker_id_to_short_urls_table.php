<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('short_urls', function (Blueprint $table): void {
            $table->foreignId('proker_id')
                ->nullable()
                ->after('created_by')
                ->constrained('prokers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('short_urls', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('proker_id');
        });
    }
};
