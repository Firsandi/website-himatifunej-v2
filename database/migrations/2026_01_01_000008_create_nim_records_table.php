<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nim_records', function (Blueprint $table) {
            $table->id();
            $table->string('nim', 32)->unique();
            $table->string('name')->index();
            $table->string('angkatan', 16)->index();
            $table->string('status', 32)->default('Aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nim_records');
    }
};
