<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('period_user', function (Blueprint $table) {
            if (! Schema::hasColumn('period_user', 'photo')) {
                $table->string('photo')->nullable()->after('sort_order');
            }
            if (! Schema::hasColumn('period_user', 'profile_video')) {
                $table->string('profile_video')->nullable()->after('photo');
            }
        });

        // Backfill existing period_user rows with each user's current official photo & video
        // so historical periods preserve their snapshot independently of future updates.
        $users = DB::table('users')
            ->select('id', 'photo', 'profile_video')
            ->where(function ($q): void {
                $q->whereNotNull('photo')->orWhereNotNull('profile_video');
            })
            ->get();

        foreach ($users as $user) {
            if ($user->photo) {
                DB::table('period_user')
                    ->where('user_id', $user->id)
                    ->whereNull('photo')
                    ->update(['photo' => $user->photo]);
            }

            if ($user->profile_video) {
                DB::table('period_user')
                    ->where('user_id', $user->id)
                    ->whereNull('profile_video')
                    ->update(['profile_video' => $user->profile_video]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('period_user', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('period_user', 'photo')) {
                $columns[] = 'photo';
            }
            if (Schema::hasColumn('period_user', 'profile_video')) {
                $columns[] = 'profile_video';
            }
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
