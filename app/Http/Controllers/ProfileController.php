<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\ProfilePhoto;
use App\Services\NotificationCenter;
use App\Services\SupabaseStorage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, NotificationCenter $notifications): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $profileChanged = $user->isDirty(['name', 'email']);
        $user->save();

        if ($profileChanged) {
            $notifications->send(
                $user,
                'account',
                'Profile updated',
                'Your SpendWise profile information was updated.',
                'profile.updated:'.$user->updated_at?->format('YmdHis.u'),
            );
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'theme' => ['required', 'in:system,light,dark'],
            'reduced_motion' => ['sometimes', 'boolean'],
        ]);

        $request->user()->update([
            'theme' => $validated['theme'],
            'reduced_motion' => $request->boolean('reduced_motion'),
        ]);

        return Redirect::route('profile.edit')->with('status', 'preferences-updated');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $file = $validated['photo'];
        $contents = $file->get();
        if ($contents === false || $contents === '') {
            throw new RuntimeException('The profile photo could not be saved.');
        }

        $oldPath = $user->profile_photo_path;

        $storedRemotely = false;
        if (SupabaseStorage::configured()) {
            $mime = $file->getMimeType() ?: 'image/jpeg';
            $extension = ['image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? 'jpg';
            $key = $user->id.'/'.Str::uuid().'.'.$extension;

            try {
                app(SupabaseStorage::class)->upload($key, $contents, $mime);
                $storedRemotely = true;
            } catch (ConnectionException|RuntimeException $e) {
                report($e);
                Log::warning('Supabase profile photo upload failed; using database storage.', ['user_id' => $user->id]);
            }
        }

        if ($storedRemotely) {
            $user->profile_photo_path = 'supabase:'.$key;
            ProfilePhoto::where('user_id', $user->id)->delete();
        } else {
            ProfilePhoto::updateOrCreate(
                ['user_id' => $user->id],
                ['mime' => $file->getMimeType() ?: 'image/jpeg', 'data' => base64_encode($contents)],
            );
            $user->profile_photo_path = 'db:'.Str::uuid();
        }

        $user->save();
        $this->deleteStoredPhoto($oldPath, $user->id);

        return Redirect::route('profile.edit')->with('status', 'profile-photo-updated');
    }

    public function showPhoto(Request $request): Response
    {
        $user = $request->user();
        $path = $user->profile_photo_path;

        if ($path !== null && str_starts_with($path, 'supabase:'.$user->id.'/')) {
            $objectPath = substr($path, 9);
            $contents = app(SupabaseStorage::class)->download($objectPath);
            $mime = match (strtolower(pathinfo($objectPath, PATHINFO_EXTENSION))) {
                'png' => 'image/png',
                'webp' => 'image/webp',
                default => 'image/jpeg',
            };
        } else {
            abort_if($path === null || ! str_starts_with($path, 'db:'), 404);
            $photo = ProfilePhoto::find($user->id);
            abort_if($photo === null, 404);

            $contents = base64_decode($photo->data);
            $mime = $photo->mime;
        }

        return response($contents, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=31536000',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function deletePhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        $oldPath = $user->profile_photo_path;
        $user->profile_photo_path = null;
        $user->save();
        ProfilePhoto::where('user_id', $user->id)->delete();
        $this->deleteStoredPhoto($oldPath, $user->id);

        return Redirect::route('profile.edit')->with('status', 'profile-photo-deleted');
    }

    private function deleteStoredPhoto(?string $path, int $userId): void
    {
        if ($path !== null && str_starts_with($path, 'supabase:'.$userId.'/')) {
            try {
                $deleted = app(SupabaseStorage::class)->delete(substr($path, 9));
            } catch (ConnectionException $e) {
                report($e);
                $deleted = false;
            }

            if (! $deleted) {
                Log::warning('Unable to remove a replaced profile photo.', ['user_id' => $userId]);
            }

            return;
        }

        if ($path === null || ! str_starts_with($path, 'profile-photos/'.$userId.'/')) {
            return;
        }

        if (! Storage::disk('public')->delete($path)) {
            Log::warning('Unable to remove a replaced profile photo.', ['user_id' => $userId]);
        }
    }
}
