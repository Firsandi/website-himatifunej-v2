<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $divisions = DB::table('divisions')->orderBy('id')->get();
        $canonicalByName = [];

        foreach ($divisions as $division) {
            $key = mb_strtolower(trim($division->name));
            if (! isset($canonicalByName[$key])) {
                $canonicalByName[$key] = $division->id;

                continue;
            }

            $canonicalId = $canonicalByName[$key];
            $duplicateId = $division->id;

            // Re-point foreign keys from duplicate division to canonical division
            DB::table('divisions')
                ->where('parent_id', $duplicateId)
                ->update(['parent_id' => $canonicalId]);

            DB::table('prokers')
                ->where('division_id', $duplicateId)
                ->update(['division_id' => $canonicalId]);

            DB::table('period_user')
                ->where('division_id', $duplicateId)
                ->update(['division_id' => $canonicalId]);

            DB::table('divisions')->where('id', $duplicateId)->delete();
        }
    }

    public function down(): void
    {
        // Data deduplication migration is intentionally irreversible
    }
};
