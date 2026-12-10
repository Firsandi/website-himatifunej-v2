<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 64)->default('info');
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('action_url')->nullable();
            $table->string('related_type', 64)->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at', 'created_at']);
        });

        Schema::table('publication_tickets', function (Blueprint $table): void {
            $table->timestamp('stage_entered_at')->nullable()->after('status');
            $table->unsignedTinyInteger('reminder_level')->default(0)->after('stage_entered_at');
            $table->timestamp('last_reminded_at')->nullable()->after('reminder_level');
        });
    }

    public function down(): void
    {
        Schema::table('publication_tickets', function (Blueprint $table): void {
            $table->dropColumn(['stage_entered_at', 'reminder_level', 'last_reminded_at']);
        });

        Schema::dropIfExists('portal_notifications');
    }
};
