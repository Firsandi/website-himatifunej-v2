<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('certificate_templates')) {
            Schema::create('certificate_templates', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('proker_id')->nullable()->constrained('prokers')->nullOnDelete();
                $table->string('name');
                $table->string('category', 50)->default('Kepanitiaan');
                $table->string('image_path');
                $table->json('layout_config')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        Schema::table('certificates', function (Blueprint $table): void {
            $table->string('file_path')->nullable()->change();

            if (! Schema::hasColumn('certificates', 'certificate_template_id')) {
                $table->foreignId('certificate_template_id')
                    ->nullable()
                    ->after('proker_id')
                    ->constrained('certificate_templates')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('certificates', 'recipient_role')) {
                $table->string('recipient_role', 150)->nullable()->after('recipient_name');
            }

            if (! Schema::hasColumn('certificates', 'public_token')) {
                $table->string('public_token', 40)->nullable()->unique()->after('certificate_number');
            }
        });

        // Backfill public_token for any existing certificates
        DB::table('certificates')
            ->whereNull('public_token')
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('certificates')
                        ->where('id', $row->id)
                        ->update(['public_token' => Str::random(24)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            if (Schema::hasColumn('certificates', 'certificate_template_id')) {
                $table->dropConstrainedForeignId('certificate_template_id');
            }
            if (Schema::hasColumn('certificates', 'recipient_role')) {
                $table->dropColumn('recipient_role');
            }
            if (Schema::hasColumn('certificates', 'public_token')) {
                $table->dropUnique(['public_token']);
                $table->dropColumn('public_token');
            }
        });

        Schema::dropIfExists('certificate_templates');
    }
};
