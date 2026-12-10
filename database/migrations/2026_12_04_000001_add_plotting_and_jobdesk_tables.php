<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proker_divisions', function (Blueprint $table) {
            $table->text('default_jobdesk')->nullable()->after('description');
            $table->boolean('is_bph_proker')->default(false)->after('default_jobdesk');
        });

        // Tandai divisi BPH Proker bawaan jika sudah ada di tabel
        DB::table('proker_divisions')
            ->whereIn('slug', ['ketua-panitia', 'sekretaris', 'bendahara'])
            ->update(['is_bph_proker' => true]);

        Schema::table('proker_users', function (Blueprint $table) {
            $table->string('level', 24)->default('anggota')->index()->after('user_id');
            $table->string('status', 24)->default('ditetapkan')->index()->after('level');
            $table->string('assigned_by', 16)->default('bph')->after('status');
            $table->foreignId('approved_by')->nullable()->after('assigned_by')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });

        Schema::create('plotting_windows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->unique()->constrained('periods')->cascadeOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_open')->default(false)->index();
            $table->boolean('is_finalized')->default(false)->index();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('max_same_division')->default(2);
            $table->unsignedTinyInteger('min_prokers')->default(1);
            $table->unsignedTinyInteger('max_prokers')->default(3);
            $table->boolean('count_bph_proker_toward_limit')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('proker_division_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proker_id')->constrained('prokers')->cascadeOnDelete();
            $table->foreignId('proker_division_id')->constrained('proker_divisions')->cascadeOnDelete();
            $table->unsignedSmallInteger('quota')->default(0);
            $table->text('custom_jobdesk')->nullable();
            $table->timestamps();

            $table->unique(['proker_id', 'proker_division_id']);
        });

        Schema::create('proker_jobdesks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proker_id')->constrained('prokers')->cascadeOnDelete();
            $table->foreignId('proker_division_id')->nullable()->constrained('proker_divisions')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('deadline_at')->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->boolean('is_from_template')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proker_jobdesks');
        Schema::dropIfExists('proker_division_quotas');
        Schema::dropIfExists('plotting_windows');

        Schema::table('proker_users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['level', 'status', 'assigned_by', 'approved_at']);
        });

        Schema::table('proker_divisions', function (Blueprint $table) {
            $table->dropColumn(['default_jobdesk', 'is_bph_proker']);
        });
    }
};
