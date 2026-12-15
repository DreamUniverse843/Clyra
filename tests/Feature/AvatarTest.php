<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_manage_their_own_avatar_and_only_administrators_can_view_another_avatar(): void
    {
        $disk = Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $url = route('avatar.show', $owner);
        $this->get(route('profile'))->assertRedirect(route('login'));
        $this->actingAs($owner)->get($url)->assertNotFound();
        $this->post(route('avatar.update'), [
            'avatar' => UploadedFile::fake()->image('photo.jpg', 640, 360),
            'user_id' => $other->id,
        ])->assertRedirect(route('profile'));
        $path = $owner->refresh()->avatar_path;
        $disk->assertExists($path);
        $this->assertNull($other->refresh()->avatar_path);
        $this->get(route('profile'))->assertOk()->assertSee($url);
        $image = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame([192, 192], array_slice(getimagesizefromstring($image->getContent()), 0, 2));
        $this->actingAs($other)->get($url)->assertNotFound();
        $this->actingAs($admin)->get($url)->assertOk();
        $this->get(route('system.users', ['view' => 'cards']))->assertSee($url);
        $this->actingAs($owner)->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->image('second.png')])->assertRedirect(route('profile'));
        $disk->assertMissing($path);
        $replacement = $owner->refresh()->avatar_path;
        $disk->assertExists($replacement);
        $this->delete(route('avatar.destroy'))->assertRedirect(route('profile'));
        $disk->assertMissing($replacement);
        $this->assertNull($owner->refresh()->avatar_path);
        $this->get($url)->assertNotFound();
    }

    public function test_invalid_uploads_leave_the_current_avatar_in_place(): void
    {
        $disk = Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'avatar_path' => 'avatars/existing.png']);
        $disk->put('avatars/existing.png', 'original');
        $this->actingAs($admin);
        foreach ([
            UploadedFile::fake()->createWithContent('invalid.jpg', '<svg></svg>'),
            UploadedFile::fake()->image('large.png')->size(2049),
            UploadedFile::fake()->image('wide.png', 4097, 16),
        ] as $invalid) {
            $this->post(route('avatar.update'), ['avatar' => $invalid])->assertSessionHasErrors('avatar');
        }
        $this->assertSame('avatars/existing.png', $admin->refresh()->avatar_path);
        $this->assertSame('original', $disk->get('avatars/existing.png'));
    }
}
