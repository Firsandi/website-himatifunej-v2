<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ithings_order_items', 'variant')) {
            Schema::table('ithings_order_items', function (Blueprint $table) {
                $table->string('variant', 255)->nullable()->change();
            });
        }

        if (Schema::hasColumn('custom_form_submissions', 'idempotency_key')) {
            Schema::table('custom_form_submissions', function (Blueprint $table) {
                $table->dropUnique(['idempotency_key']);
                $table->unique(['custom_form_id', 'idempotency_key'], 'custom_form_submissions_form_idempotency_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('custom_form_submissions', 'idempotency_key')) {
            Schema::table('custom_form_submissions', function (Blueprint $table) {
                $table->dropUnique('custom_form_submissions_form_idempotency_unique');
                $table->unique('idempotency_key');
            });
        }

        if (Schema::hasColumn('ithings_order_items', 'variant')) {
            Schema::table('ithings_order_items', function (Blueprint $table) {
                $table->string('variant', 100)->nullable()->change();
            });
        }
    }
};
