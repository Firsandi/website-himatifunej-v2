<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_ticket_reactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('publication_ticket_id')->constrained('publication_tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reaction', 32)->default('aman');
            $table->timestamps();

            $table->unique(['publication_ticket_id', 'user_id', 'reaction'], 'pub_ticket_reactions_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_ticket_reactions');
    }
};
