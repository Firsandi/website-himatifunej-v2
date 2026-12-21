<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ithings_products', function (Blueprint $table) {
            $table->string('order_type', 20)->default('po')->index()->after('status');
            $table->unsignedInteger('stock')->nullable()->after('order_type');
            $table->boolean('is_featured')->default(false)->after('stock');
        });

        Schema::create('ithings_batches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->date('close_date')->nullable();
            $table->string('pickup_schedule')->nullable();
            $table->string('pickup_location')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('ithings_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 32)->unique();
            $table->foreignId('batch_id')->nullable()->constrained('ithings_batches')->nullOnDelete();
            $table->string('buyer_type', 20)->default('ti');
            $table->string('buyer_name', 150);
            $table->string('buyer_whatsapp', 30);
            $table->string('buyer_email', 150)->nullable();
            $table->string('buyer_nim', 30)->nullable();
            $table->string('buyer_angkatan', 10)->nullable();
            $table->string('buyer_affiliation', 150)->nullable();
            $table->string('delivery_method', 20)->default('pickup');
            $table->text('shipping_address')->nullable();
            $table->string('shipping_city', 150)->nullable();
            $table->string('shipping_postal_code', 20)->nullable();
            $table->string('courier_preference', 50)->nullable();
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->string('tracking_number', 100)->nullable();
            $table->text('buyer_notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->string('status', 30)->default('pending')->index();
            $table->string('payment_status', 20)->default('unpaid')->index();
            $table->string('payment_method', 30)->nullable();
            $table->string('payment_proof_path', 255)->nullable();
            $table->timestamp('payment_proof_uploaded_at')->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ithings_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('ithings_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('ithings_products')->nullOnDelete();
            $table->string('product_name', 255);
            $table->string('variant', 100)->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('subtotal', 12, 2);
            $table->string('item_notes', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ithings_order_items');
        Schema::dropIfExists('ithings_orders');
        Schema::dropIfExists('ithings_batches');

        Schema::table('ithings_products', function (Blueprint $table) {
            $table->dropColumn(['order_type', 'stock', 'is_featured']);
        });
    }
};
