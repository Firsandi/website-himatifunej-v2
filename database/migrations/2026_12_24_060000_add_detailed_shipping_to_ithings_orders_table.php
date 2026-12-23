<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ithings_orders', function (Blueprint $table): void {
            $table->string('shipping_province', 100)->nullable()->after('delivery_method');
            $table->string('shipping_district', 100)->nullable()->after('shipping_city');
            $table->string('shipping_village', 100)->nullable()->after('shipping_district');
            $table->string('shipping_landmark', 255)->nullable()->after('shipping_address');
            $table->decimal('shipping_lat', 10, 7)->nullable()->after('shipping_postal_code');
            $table->decimal('shipping_lng', 10, 7)->nullable()->after('shipping_lat');
        });
    }

    public function down(): void
    {
        Schema::table('ithings_orders', function (Blueprint $table): void {
            $table->dropColumn([
                'shipping_province',
                'shipping_district',
                'shipping_village',
                'shipping_landmark',
                'shipping_lat',
                'shipping_lng',
            ]);
        });
    }
};
