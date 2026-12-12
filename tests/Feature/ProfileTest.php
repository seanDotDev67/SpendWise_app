<?php

namespace Tests\Feature;

use App\Models\ProfilePhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk()
            ->assertSee('sw-sidebar')
            ->assertSee('position: fixed', false)
            ->assertSee('sw-topbar')
            ->assertSee('profile-intro')
            ->assertSee('Your personal space')
            ->assertSee('Save changes')
            ->assertSee('Update password')
            ->assertSee('Profile Information')
            ->assertSee('Profile photo')
            ->assertSee('Appearance & accessibility')
            ->assertSee('Reduce motion')
            ->assertSee('Update Password')
            ->assertSee('Delete Account');
    }

    public function test_light_is_the_default_theme_for_new_users(): void
    {
        $user = User::factory()->create();

        $this->assertSame('light', $user->theme);
        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('data-theme="light"', false)
            ->assertSee('value="light" checked', false);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_upload_replace_and_remove_their_profile_photo(): void
    {
        $this->fakeSupabaseStorage();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.photo.update'), [
                'photo' => $this->fakePng('portrait.png'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'profile-photo-updated');

        $storedPath = $user->refresh()->profile_photo_path;
        $this->assertStringStartsWith('supabase:'.$user->id.'/', $storedPath);
        $this->assertDatabaseMissing('profile_photos', ['user_id' => $user->id]);

        $photoUrl = $user->profilePhotoUrl();
        $profilePage = $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee($photoUrl, false);
        $profilePage->assertSeeInOrder([
            '<div class="sw-avatar">',
            '<img src="'.$photoUrl.'" alt="">',
        ], false);

        $this->post(route('profile.photo.update'), [
            'photo' => $this->fakePng('new-portrait.png'),
        ])->assertRedirect(route('profile.edit'));
        $this->assertSame(0, ProfilePhoto::count());

        $this->delete(route('profile.photo.delete'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'profile-photo-deleted');

        $this->assertNull($user->refresh()->profile_photo_path);
        $this->assertDatabaseMissing('profile_photos', ['user_id' => $user->id]);
        $this->get(route('profile.photo.show'))->assertNotFound();
        Http::assertSentCount(4);
    }

    public function test_supabase_profile_photo_is_served_through_the_authenticated_app_url(): void
    {
        config([
            'services.supabase.url' => 'https://storage.example.test',
            'services.supabase.service_key' => 'test-service-key',
            'services.supabase.bucket' => 'profile-photos',
        ]);
        $imageContents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r4sAAAAASUVORK5CYII=',
            true,
        );
        Http::fake(function (ClientRequest $request) use ($imageContents) {
            return $request->method() === 'GET'
                ? Http::response($imageContents, 200, ['Content-Type' => 'image/png'])
                : Http::response('', 200);
        });
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.photo.update'), [
                'photo' => UploadedFile::fake()->createWithContent('portrait.png', $imageContents),
            ])
            ->assertRedirect(route('profile.edit'));

        $photoUrl = $user->refresh()->profilePhotoUrl();
        $this->assertStringStartsWith(route('profile.photo.show', [], false), $photoUrl);
        $this->get($photoUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertContent($imageContents);

        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer test-service-key'));
    }

    public function test_profile_photo_upload_falls_back_to_database_when_supabase_is_unreachable(): void
    {
        config([
            'services.supabase.url' => 'https://storage.example.test',
            'services.supabase.service_key' => 'test-service-key',
            'services.supabase.bucket' => 'profile-photos',
        ]);
        Http::fake(fn () => throw new ConnectionException('Storage host could not be resolved.'));
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.photo.update'), ['photo' => $this->fakePng('portrait.png')])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'profile-photo-updated');

        $this->assertStringStartsWith('db:', $user->refresh()->profile_photo_path);
        $this->assertDatabaseHas('profile_photos', ['user_id' => $user->id]);
        $this->get(route('profile.photo.show'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_profile_photo_survives_logout_and_login(): void
    {
        $this->fakeSupabaseStorage();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.photo.update'), ['photo' => $this->fakePng('a.png')])
            ->assertRedirect(route('profile.edit'));
        $photoUrl = $user->refresh()->profilePhotoUrl();

        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
        $this->get(route('profile.photo.show'))->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
        $this->get(route('profile.edit'))->assertSee($photoUrl, false);
        $this->get($photoUrl)->assertOk()->assertContent('image');
        Http::assertSentCount(2);
    }

    public function test_profile_photo_is_only_served_to_its_owner(): void
    {
        config([
            'services.supabase.url' => '',
            'services.supabase.service_key' => null,
        ]);
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)->post(route('profile.photo.update'), ['photo' => $this->fakePng('a.png')]);

        $this->actingAs($owner)->get(route('profile.photo.show'))->assertOk();
        $this->actingAs($other)->get(route('profile.photo.show'))->assertNotFound();
    }

    public function test_profile_photo_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->post(route('profile.photo.update'), [
                'photo' => UploadedFile::fake()->createWithContent('payload.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('photo');

        $this->assertNull($user->refresh()->profile_photo_path);
    }

    public function test_user_can_save_theme_and_accessibility_preferences_across_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.preferences'), [
                'theme' => 'dark',
                'reduced_motion' => '1',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'preferences-updated');

        $user->refresh();
        $this->assertSame('dark', $user->theme);
        $this->assertTrue($user->reduced_motion);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('data-theme="dark" data-reduced-motion="true"', false)
            ->assertSee('value="dark" checked', false);

        $this->get(route('budgets.index'))
            ->assertOk()
            ->assertSee('data-theme="dark" data-reduced-motion="true"', false);

        $this->patch(route('profile.preferences'), ['theme' => 'light'])
            ->assertRedirect(route('profile.edit'));
        $this->assertSame('light', $user->refresh()->theme);
        $this->assertFalse($user->reduced_motion);
    }

    public function test_dark_theme_styles_cover_charts_navigation_and_standalone_pages(): void
    {
        $user = User::factory()->create(['theme' => 'dark']);

        foreach (['reports.index', 'budgets.index', 'categories.index', 'dashboard', 'transactions.page'] as $route) {
            $this->actingAs($user)
                ->get(route($route))
                ->assertOk()
                ->assertSee('body[data-theme="dark"] .sw-nav a.active { background-color', false)
                ->assertSee('body[data-theme="system"] .report-grid-line { stroke', false)
                ->assertSee('body[data-theme="dark"] .report-donut-hole { background', false)
                ->assertSee('body[data-theme="dark"] .gauge-track { stroke', false)
                ->assertSee('body[data-theme="dark"] .swv-card { border-color', false);
        }
    }

    public function test_preferences_reject_unsupported_themes(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('profile.edit'))
            ->patch(route('profile.preferences'), ['theme' => 'neon'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('theme');
    }

    private function fakePng(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r4sAAAAASUVORK5CYII=', true)
        );
    }

    private function fakeSupabaseStorage(): void
    {
        config([
            'services.supabase.url' => 'https://storage.example.test',
            'services.supabase.service_key' => 'test-service-key',
            'services.supabase.bucket' => 'profile-photos',
        ]);

        Http::fake(function (ClientRequest $request) {
            return $request->method() === 'GET'
                ? Http::response('image', 200)
                : Http::response('', 200);
        });
    }

    public function test_user_can_schedule_account_deletion_without_immediate_removal(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
                'confirmation' => '1',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNotNull($user->fresh()->deletion_requested_at);
        $this->assertNotNull($user->fresh()->deletion_scheduled_at);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
                'confirmation' => '1',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
