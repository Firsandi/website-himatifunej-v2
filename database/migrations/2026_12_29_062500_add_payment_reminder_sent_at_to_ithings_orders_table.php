<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ithings_orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('ithings_orders', 'payment_reminder_sent_at')) {
                $table->timestamp('payment_reminder_sent_at')->nullable()->after('payment_proof_uploaded_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ithings_orders', function (Blueprint $table): void {
            if (Schema::hasColumn('ithings_orders', 'payment_reminder_sent_at')) {
                $table->dropColumn('payment_reminder_sent_at');
            }
        });
    }
};
