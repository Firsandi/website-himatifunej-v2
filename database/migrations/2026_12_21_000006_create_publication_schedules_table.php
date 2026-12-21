<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proker_id')->constrained('prokers')->cascadeOnDelete();
            $table->foreignId('ticket_id')->nullable()->constrained('publication_tickets')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 20)->index(); // instagram | whatsapp
            $table->date('publish_date')->index();
            $table->string('publish_time', 10)->nullable();
            $table->string('content_type', 50);
            $table->json('target_divisions')->nullable();
            $table->string('notes', 255);
            $table->string('status', 20)->default('pending')->index(); // pending | approved | revision | published
            $table->text('review_note')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_schedules');
    }
};
