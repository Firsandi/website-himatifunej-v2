<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proker_archives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proker_id')->constrained('prokers')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('slot_key', 40)->nullable();
            $table->string('category', 60)->default('Lainnya');
            $table->string('title');
            $table->string('url', 2048);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['proker_id', 'slot_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proker_archives');
    }
};
