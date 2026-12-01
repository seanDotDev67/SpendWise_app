<section class="profile-section">
    <header class="profile-section-header">
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Schedule your SpendWise account for permanent deletion. You will have 30 days to recover it before your account and associated personal data are removed.') }}
        </p>
    </header>

    <x-danger-button
        class="profile-danger"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete Account') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium text-gray-900">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                {{ __('Your account will be scheduled for permanent deletion 30 days after your request. You will be signed out immediately, and your financial records and profile data will be permanently removed when the recovery period ends. Sign in before then and cancel the request to keep your account.') }}
            </p>

            @if ($user->google_id)
                <div class="mt-6">
                    <a class="profile-secondary text-decoration-none" href="{{ route('auth.google.reauthorize-deletion') }}">
                        <i class="bi bi-google me-2" aria-hidden="true"></i>Confirm with Google
                    </a>
                    @if (session('status') === 'google-reauthenticated')
                        <p class="profile-saved mt-2" role="status">Google identity confirmed. Submit the request below to continue.</p>
                    @endif
                    <x-input-error :messages="$errors->userDeletion->get('identity')" class="profile-error" />
                </div>
            @else
                <div class="mt-6">
                    <x-input-label for="password" value="{{ __('Password') }}" class="sr-only profile-label" />

                    <x-text-input
                        id="password"
                        name="password"
                        type="password"
                        class="profile-input"
                        placeholder="{{ __('Password') }}"
                        autocomplete="current-password"
                    />

                    <x-input-error :messages="$errors->userDeletion->get('password')" class="profile-error" />
                </div>
            @endif

            <label class="d-flex align-items-start gap-2 mt-4 small text-secondary">
                <input type="checkbox" name="confirmation" value="1" required @checked(old('confirmation'))>
                <span>{{ __('I understand that my account will be permanently deleted after the 30-day recovery period unless I cancel the request.') }}</span>
            </label>
            <x-input-error :messages="$errors->userDeletion->get('confirmation')" class="profile-error mt-1" />

            <div class="mt-6 flex justify-end">
                <x-secondary-button class="profile-secondary" x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="profile-danger ms-3">
                    {{ __('Schedule Deletion') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
