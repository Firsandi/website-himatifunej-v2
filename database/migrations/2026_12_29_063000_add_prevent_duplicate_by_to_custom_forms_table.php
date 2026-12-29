<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_forms', function (Blueprint $table): void {
            if (! Schema::hasColumn('custom_forms', 'prevent_duplicate_by')) {
                $table->string('prevent_duplicate_by', 20)->nullable()->after('max_responses');
            }
        });
    }

    public function down(): void
    {
        Schema::table('custom_forms', function (Blueprint $table): void {
            if (Schema::hasColumn('custom_forms', 'prevent_duplicate_by')) {
                $table->dropColumn('prevent_duplicate_by');
            }
        });
    }
};
