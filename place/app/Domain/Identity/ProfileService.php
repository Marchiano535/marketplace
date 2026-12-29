<?php

namespace App\Domain\Identity;

use App\Domain\Support\UploadedFileValidator;
use App\Exceptions\DomainException;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProfileService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(User $user, array $data, ?UploadedFile $avatar = null): User
    {
        $attributes = Arr::only($data, ['name', 'full_name', 'phone', 'email']);

        if (array_key_exists('name', $attributes) && (! is_string($attributes['name']) || trim($attributes['name']) === '')) {
            throw new DomainException('Nama wajib diisi.');
        }

        if (array_key_exists('email', $attributes)) {
            $email = filter_var($attributes['email'], FILTER_VALIDATE_EMAIL);
            if ($email === false) {
                throw new DomainException('Format email tidak valid.');
            }

            $taken = User::where('email', $email)->whereKeyNot($user->id)->exists();
            if ($taken) {
                throw new DomainException('Email sudah digunakan.');
            }
            $attributes['email'] = $email;
        }

        $newAvatar = null;
        if ($avatar) {
            UploadedFileValidator::assertImage($avatar, 'Avatar');
            $newAvatar = $avatar->store('avatars', 'public');

            if ($newAvatar === false) {
                throw new DomainException('Avatar gagal disimpan.');
            }
        }

        try {
            $oldAvatar = $user->avatar;
            $user->update([...$attributes, ...($newAvatar ? ['avatar' => $newAvatar] : [])]);

            if ($newAvatar && $oldAvatar) {
                Storage::disk('public')->delete($oldAvatar);
            }
        } catch (Throwable $e) {
            if ($newAvatar) {
                Storage::disk('public')->delete($newAvatar);
            }

            throw $e;
        }

        return $user->refresh();
    }
}
