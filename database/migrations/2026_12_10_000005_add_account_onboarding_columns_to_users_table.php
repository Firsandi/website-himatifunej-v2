<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar')->nullable()->after('photo');
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->timestamp('onboarded_at')->nullable()->after('must_change_password');
            $table->timestamp('tour_completed_at')->nullable()->after('onboarded_at');
            $table->timestamp('last_login_at')->nullable()->after('tour_completed_at');
            $table->timestamp('password_set_at')->nullable()->after('last_login_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'avatar',
                'must_change_password',
                'onboarded_at',
                'tour_completed_at',
                'last_login_at',
                'password_set_at',
            ]);
        });
    }
};
