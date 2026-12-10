<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proker_jobdesks', function (Blueprint $table): void {
            $table->string('submission_url', 2048)->nullable()->after('status');
            $table->string('submission_file_path', 500)->nullable()->after('submission_url');
            $table->string('submission_file_name', 255)->nullable()->after('submission_file_path');
            $table->text('submission_note')->nullable()->after('submission_file_name');
            $table->foreignId('submitted_by')
                ->nullable()
                ->after('submission_note')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('submitted_at')->nullable()->after('submitted_by');
        });
    }

    public function down(): void
    {
        Schema::table('proker_jobdesks', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropColumn([
                'submission_url',
                'submission_file_path',
                'submission_file_name',
                'submission_note',
                'submitted_at',
            ]);
        });
    }
};
