<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('elections', function (Blueprint $table): void {
            $table->boolean('auto_send_online_tokens')->default(true)->after('show_results_publicly');
            $table->timestamp('auto_tokens_dispatched_at')->nullable()->after('auto_send_online_tokens');
            $table->string('kiosk_pin', 12)->default('1234')->after('auto_tokens_dispatched_at');
        });

        Schema::table('election_voters', function (Blueprint $table): void {
            $table->string('voting_mode', 20)->default('online')->after('token');
            $table->string('vote_channel', 20)->nullable()->after('voted_at');
            $table->index(['election_id', 'voting_mode']);
        });

        Schema::table('custom_forms', function (Blueprint $table): void {
            $table->foreignId('election_id')->nullable()->after('proker_id')
                ->constrained('elections')->nullOnDelete();
        });

        Schema::table('custom_form_fields', function (Blueprint $table): void {
            $table->string('election_role', 30)->nullable()->after('type');
        });

        Schema::create('election_kiosks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('election_id')->constrained('elections')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('code', 40);
            $table->string('pairing_pin', 8);
            $table->foreignId('active_voter_id')->nullable()->constrained('election_voters')->nullOnDelete();
            $table->timestamp('unlocked_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_voted_at')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->unique(['election_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('election_kiosks');

        Schema::table('custom_form_fields', function (Blueprint $table): void {
            $table->dropColumn('election_role');
        });

        Schema::table('custom_forms', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('election_id');
        });

        Schema::table('election_voters', function (Blueprint $table): void {
            $table->dropIndex(['election_id', 'voting_mode']);
            $table->dropColumn(['voting_mode', 'vote_channel']);
        });

        Schema::table('elections', function (Blueprint $table): void {
            $table->dropColumn(['auto_send_online_tokens', 'auto_tokens_dispatched_at', 'kiosk_pin']);
        });
    }
};
