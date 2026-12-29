<?php

namespace Tests\Feature\M1;

use App\Domain\Identity\ProfileService;
use App\Exceptions\DomainException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_update_replaces_avatar_and_rejects_duplicate_email(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $other = User::factory()->create();
        $oldAvatar = UploadedFile::fake()->image('lama.jpg')->store('avatars', 'public');
        $user->update(['avatar' => $oldAvatar]);

        $updated = app(ProfileService::class)->updateProfile($user, [
            'name' => 'Nama Baru',
            'full_name' => 'Nama Lengkap Baru',
            'phone' => '081200000000',
            'email' => 'baru@example.test',
        ], UploadedFile::fake()->image('baru.png'));

        $this->assertSame('Nama Baru', $updated->name);
        $this->assertSame('Nama Lengkap Baru', $updated->full_name);
        $this->assertSame('081200000000', $updated->phone);
        $this->assertSame('baru@example.test', $updated->email);
        $this->assertNotSame($oldAvatar, $updated->avatar);
        Storage::disk('public')->assertMissing($oldAvatar);
        Storage::disk('public')->assertExists($updated->avatar);

        try {
            app(ProfileService::class)->updateProfile($user, ['email' => $other->email]);
            $this->fail('Email yang sudah dipakai seharusnya ditolak.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }
    }
}
