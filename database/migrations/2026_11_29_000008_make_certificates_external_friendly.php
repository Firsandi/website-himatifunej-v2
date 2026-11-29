<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $table->string('nim', 32)->nullable()->change();
            $table->string('institution')->nullable()->after('nim');
            $table->string('recipient_email')->nullable()->after('institution');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $table->dropColumn(['institution', 'recipient_email']);
            $table->string('nim', 32)->nullable(false)->change();
        });
    }
};
