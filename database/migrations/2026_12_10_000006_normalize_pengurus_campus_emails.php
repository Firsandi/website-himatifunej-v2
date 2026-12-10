<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $pengurusList = DB::table('users')
            ->where('role', UserRole::Pengurus->value)
            ->whereNotNull('nim')
            ->get(['id', 'nim', 'email']);

        foreach ($pengurusList as $row) {
            $cleanNim = preg_replace('/\s+/', '', (string) $row->nim);
            if ($cleanNim === '' || ! ctype_digit($cleanNim)) {
                continue;
            }

            $campusEmail = strtolower($cleanNim).'@mail.unej.ac.id';
            if (strtolower((string) $row->email) === $campusEmail) {
                continue;
            }

            $conflict = DB::table('users')
                ->whereRaw('LOWER(email) = ?', [$campusEmail])
                ->where('id', '!=', $row->id)
                ->exists();

            if (! $conflict) {
                DB::table('users')
                    ->where('id', $row->id)
                    ->update(['email' => $campusEmail]);
            }
        }
    }

    public function down(): void
    {
        // One-way normalization to official campus emails
    }
};
