<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meetings', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('scope', 32)->default('all_pengurus'); // all_pengurus | bph_umum | division | proker
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->foreignId('proker_id')->nullable()->constrained('prokers')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scheduled_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('location_type', 20)->default('offline'); // offline | online | hybrid
            $table->string('location')->nullable();
            $table->string('meeting_url', 2048)->nullable();
            $table->text('agenda')->nullable();
            $table->string('notulensi_url', 2048)->nullable();
            $table->timestamp('reminded_24h_at')->nullable();
            $table->timestamp('reminded_1h_at')->nullable();
            $table->timestamps();

            $table->index(['scheduled_at', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meetings');
    }
};
