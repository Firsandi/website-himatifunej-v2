<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proker_id')->nullable()->constrained('prokers')->nullOnDelete();
            $table->string('title');
            $table->string('category', 50)->default('Kepanitiaan');
            $table->string('recipient_name');
            $table->string('nim', 32)->index();
            $table->string('certificate_number', 100)->nullable();
            $table->string('file_path');
            $table->date('issued_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
