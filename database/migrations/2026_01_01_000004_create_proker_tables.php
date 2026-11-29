<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proker_divisions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('prokers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->nullable()->constrained('periods')->nullOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_registration_open')->default(false);
            $table->boolean('status')->default(true)->index();
            $table->string('link_registration')->nullable();
            $table->string('link_instagram')->nullable();
            $table->string('link_storage_document')->nullable();
            $table->string('link_storage_certificate')->nullable();
            $table->string('link_storage_pdd_documentation')->nullable();
            $table->string('link_contact_person')->nullable();
            $table->json('timeline')->nullable();
            $table->boolean('is_timeline_open')->default(false);
            $table->json('dokumentasi')->nullable();
            $table->boolean('is_dokumentasi_open')->default(false);
            $table->timestamps();
        });

        Schema::create('proker_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proker_id')->constrained('prokers')->cascadeOnDelete();
            $table->foreignId('proker_division_id')->constrained('proker_divisions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('nim', 32);
            $table->string('phone', 32)->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proker_users');
        Schema::dropIfExists('prokers');
        Schema::dropIfExists('proker_divisions');
    }
};
