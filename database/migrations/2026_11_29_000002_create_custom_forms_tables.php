<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_forms', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->text('success_message')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('custom_form_fields', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('custom_form_id')->constrained('custom_forms')->cascadeOnDelete();
            $table->string('label');
            $table->string('description')->nullable();
            $table->string('type', 32)->default('short_text');
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('custom_form_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('custom_form_id')->constrained('custom_forms')->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('custom_form_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained('custom_form_submissions')->cascadeOnDelete();
            $table->foreignId('field_id')->constrained('custom_form_fields')->cascadeOnDelete();
            $table->longText('value')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_form_answers');
        Schema::dropIfExists('custom_form_submissions');
        Schema::dropIfExists('custom_form_fields');
        Schema::dropIfExists('custom_forms');
    }
};
