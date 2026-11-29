<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('elections', function (Blueprint $table) {
            $table->id();
            $table->string('year', 16);
            $table->text('theme');
            $table->dateTime('campaign_start_at');
            $table->dateTime('voting_start_at');
            $table->dateTime('voting_end_at');
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('election_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained('elections')->cascadeOnDelete();
            $table->unsignedInteger('nomor_urut')->default(1);
            $table->string('nama');
            $table->string('nim', 32);
            $table->string('photo')->nullable();
            $table->longText('visi');
            $table->json('misi');
            $table->timestamps();

            $table->unique(['election_id', 'nim']);
        });

        Schema::create('election_voters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained('elections')->cascadeOnDelete();
            $table->string('nim', 32);
            $table->string('token', 64);
            $table->boolean('has_voted')->default(false)->index();
            $table->timestamp('voted_at')->nullable();
            $table->tinyInteger('email_status')->default(0);
            $table->timestamps();

            $table->unique(['election_id', 'nim']);
        });

        Schema::create('election_ballots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained('elections')->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('election_candidates')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('election_ballots');
        Schema::dropIfExists('election_voters');
        Schema::dropIfExists('election_candidates');
        Schema::dropIfExists('elections');
    }
};
