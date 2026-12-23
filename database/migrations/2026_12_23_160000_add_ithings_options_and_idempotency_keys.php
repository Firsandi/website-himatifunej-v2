<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ithings_products', 'option_groups')) {
            Schema::table('ithings_products', function (Blueprint $table): void {
                $table->json('option_groups')->nullable()->after('size');
            });
        }

        if (! Schema::hasColumn('ithings_orders', 'idempotency_key')) {
            Schema::table('ithings_orders', function (Blueprint $table): void {
                $table->string('idempotency_key', 64)->nullable()->unique()->after('order_code');
            });
        }

        if (! Schema::hasColumn('custom_form_submissions', 'idempotency_key')) {
            Schema::table('custom_form_submissions', function (Blueprint $table): void {
                $table->string('idempotency_key', 64)->nullable()->unique()->after('custom_form_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('custom_form_submissions', 'idempotency_key')) {
            Schema::table('custom_form_submissions', function (Blueprint $table): void {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            });
        }

        if (Schema::hasColumn('ithings_orders', 'idempotency_key')) {
            Schema::table('ithings_orders', function (Blueprint $table): void {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            });
        }

        if (Schema::hasColumn('ithings_products', 'option_groups')) {
            Schema::table('ithings_products', function (Blueprint $table): void {
                $table->dropColumn('option_groups');
            });
        }
    }
};
