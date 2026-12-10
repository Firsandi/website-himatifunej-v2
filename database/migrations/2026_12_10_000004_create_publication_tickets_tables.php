<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proker_id')->constrained('prokers')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('content_type', 40)->default('Poster');
            $table->date('target_publish_at')->nullable();
            $table->string('status', 40)->default('draft_script')->index();
            $table->text('script_content')->nullable();
            $table->string('script_url', 2048)->nullable();
            $table->string('design_url', 2048)->nullable();
            $table->text('design_note')->nullable();
            $table->string('published_url', 2048)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('publication_ticket_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('publication_ticket_id')->constrained('publication_tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_ticket_logs');
        Schema::dropIfExists('publication_tickets');
    }
};
