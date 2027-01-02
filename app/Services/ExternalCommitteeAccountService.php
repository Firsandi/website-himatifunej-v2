<?php

namespace App\Services;

use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExternalCommitteeAccountService
{
    /**
     * Provision (or reuse/reactivate) a scoped External Committee User account
     * and link it to the given proker & SIE division.
     *
     * @param  array{name: string, nim: string, email?: ?string, phone?: ?string, note?: ?string}  $data
     * @return array{proker_user: ProkerUser, user: User, plain_password: ?string, is_new_account: bool, is_unej_email: bool}
     */
    public function provisionForProker(Proker $proker, ProkerDivision $division, array $data, User $actor): array
    {
        $name = trim($data['name']);
        $nim = User::normalizeValidNim($data['nim'] ?? null);
        $phone = trim((string) ($data['phone'] ?? '')) ?: null;
        $note = trim((string) ($data['note'] ?? '')) ?: null;
        $inputEmail = strtolower(trim((string) ($data['email'] ?? '')));

        if ($nim !== null && ctype_digit($nim)) {
            // Mahasiswa UNEJ ber-NIM selalu terikat email kampus agar tidak bisa pre-hijack lewat email pribadi.
            $email = strtolower($nim).'@mail.unej.ac.id';
        } elseif ($inputEmail !== '') {
            $email = $inputEmail;
        } else {
            throw ValidationException::withMessages([
                'email' => 'Email wajib diisi jika NIM tidak berupa angka mahasiswa UNEJ.',
            ]);
        }

        return DB::transaction(function () use ($proker, $division, $actor, $name, $nim, $phone, $note, $email): array {
            $existingUser = User::query()
                ->where(function ($query) use ($nim, $email): void {
                    $query->whereRaw('LOWER(email) = ?', [$email]);
                    if ($nim !== null) {
                        $query->orWhere('nim', $nim);
                    }
                })
                ->first();

            if ($existingUser && ! $existingUser->isExternal()) {
                throw ValidationException::withMessages([
                    'committee' => "{$existingUser->name} sudah terdaftar sebagai pengurus atau admin internal HIMATIF. Tambahkan melalui jalur pengurus internal.",
                ]);
            }

            if ($existingUser) {
                $alreadyInProker = ProkerUser::query()
                    ->where('proker_id', $proker->id)
                    ->where('user_id', $existingUser->id)
                    ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
                    ->exists();

                if ($alreadyInProker) {
                    throw ValidationException::withMessages([
                        'committee' => "{$existingUser->name} sudah terdaftar sebagai panitia pada {$proker->name}.",
                    ]);
                }

                $updates = ['is_active' => true];
                if ($name !== '') {
                    $updates['name'] = $name;
                }
                if ($phone !== null) {
                    $updates['phone'] = $phone;
                }
                $existingUser->forceFill($updates)->save();

                $user = $existingUser;
                $plainPassword = null;
                $isNewAccount = false;
            } else {
                $plainPassword = Str::password(10, letters: true, numbers: true, symbols: false);

                $user = User::query()->create([
                    'role' => UserRole::External,
                    'name' => $name,
                    'nim' => $nim,
                    'email' => $email,
                    'password' => $plainPassword,
                    'phone' => $phone,
                    'is_active' => true,
                    'must_change_password' => false,
                ]);

                $isNewAccount = true;
            }

            $prokerUser = $proker->prokerUsers()->create([
                'proker_division_id' => $division->id,
                'user_id' => $user->id,
                'name' => $name,
                'nim' => $nim ?? '-',
                'phone' => $phone,
                'note' => $note,
                'level' => ProkerMemberLevel::Anggota,
                'status' => ProkerAssignmentStatus::Ditetapkan,
                'assigned_by' => 'external',
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            return [
                'proker_user' => $prokerUser,
                'user' => $user,
                'plain_password' => $plainPassword,
                'is_new_account' => $isNewAccount,
                'is_unej_email' => str_ends_with(strtolower($user->email), '@mail.unej.ac.id'),
            ];
        });
    }

    /**
     * Build the 1-click flash payload displayed to BPH/Admin after registering an external member.
     *
     * @param  array{proker_user: ProkerUser, user: User, plain_password: ?string, is_new_account: bool, is_unej_email: bool}  $result
     * @return array<string, mixed>
     */
    public function buildCredentialsFlash(array $result, Proker $proker, ProkerDivision $division): array
    {
        return [
            'name' => $result['user']->name,
            'nim' => $result['user']->nim ?: '-',
            'email' => $result['user']->email,
            'proker_name' => $proker->name,
            'division_name' => $division->name,
            'is_unej_email' => $result['is_unej_email'],
            'plain_password' => $result['plain_password'],
            'is_new_account' => $result['is_new_account'],
            'login_url' => route('login'),
        ];
    }
}
