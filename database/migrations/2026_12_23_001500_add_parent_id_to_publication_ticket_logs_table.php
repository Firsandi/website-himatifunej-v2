<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publication_ticket_logs', function (Blueprint $table): void {
            $table->foreignId('parent_id')
                ->nullable()
                ->after('user_id')
                ->constrained('publication_ticket_logs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('publication_ticket_logs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
