<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ithings_products', function (Blueprint $table) {
            if (! Schema::hasColumn('ithings_products', 'model_3d')) {
                $table->string('model_3d')->nullable()->after('size_chart_photo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ithings_products', function (Blueprint $table) {
            if (Schema::hasColumn('ithings_products', 'model_3d')) {
                $table->dropColumn('model_3d');
            }
        });
    }
};
