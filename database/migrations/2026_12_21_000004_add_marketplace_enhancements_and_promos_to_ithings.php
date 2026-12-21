<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ithings_products', function (Blueprint $table) {
            $table->decimal('compare_price', 12, 2)->nullable()->after('price');
            $table->json('gallery_photos')->nullable()->after('photo');
            $table->string('size_chart_photo', 255)->nullable()->after('gallery_photos');
            $table->string('badge_label', 40)->nullable()->after('is_featured');
        });

        Schema::create('ithings_promos', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('discount_type', 15); // percent | fixed
            $table->decimal('discount_value', 12, 2);
            $table->decimal('max_discount', 12, 2)->nullable();
            $table->decimal('min_subtotal', 12, 2)->default(0);
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->unsignedInteger('max_uses_per_buyer')->default(1);
            $table->string('buyer_type_restriction', 20)->default('all'); // all | ti | umum
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('ithings_orders', function (Blueprint $table) {
            $table->foreignId('promo_id')->nullable()->after('batch_id')->constrained('ithings_promos')->nullOnDelete();
            $table->string('promo_code', 40)->nullable()->after('promo_id');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('ithings_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_id');
            $table->dropColumn(['promo_code', 'discount_amount']);
        });

        Schema::dropIfExists('ithings_promos');

        Schema::table('ithings_products', function (Blueprint $table) {
            $table->dropColumn(['compare_price', 'gallery_photos', 'size_chart_photo', 'badge_label']);
        });
    }
};
