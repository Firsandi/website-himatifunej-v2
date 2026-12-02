<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('election_candidates', function (Blueprint $table) {
            $table->unique(['election_id', 'nomor_urut'], 'election_candidates_election_id_nomor_urut_unique');
        });
    }

    public function down(): void
    {
        Schema::table('election_candidates', function (Blueprint $table) {
            $table->dropUnique('election_candidates_election_id_nomor_urut_unique');
        });
    }
};
