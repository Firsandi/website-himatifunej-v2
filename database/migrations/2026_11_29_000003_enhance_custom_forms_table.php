<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_forms', function (Blueprint $table): void {
            $table->foreignId('proker_id')->nullable()->after('id')->constrained('prokers')->nullOnDelete();
            $table->string('banner_image')->nullable()->after('description');
            $table->string('accent_color', 20)->default('#910E19')->after('banner_image');
            $table->unsignedInteger('max_responses')->nullable()->after('closes_at');
        });
    }

    public function down(): void
    {
        Schema::table('custom_forms', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('proker_id');
            $table->dropColumn(['banner_image', 'accent_color', 'max_responses']);
        });
    }
};
