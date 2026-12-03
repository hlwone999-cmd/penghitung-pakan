<x-guest-layout>
    <h2 class="section-title">Masuk</h2>
    <p class="muted mb-6 mt-1">Gunakan akun yang telah terdaftar.</p>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="mt-1"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex cursor-pointer items-center py-1">
                <input id="remember_me" type="checkbox" class="h-5 w-5 rounded border-ink-900/25 text-ink-900 focus:ring-sun-300" name="remember">
                <span class="ms-2 text-sm text-ink-700">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="mt-6 flex flex-col-reverse items-stretch gap-4 sm:flex-row sm:items-center sm:justify-between">
            @if (Route::has('password.request'))
                <a class="link text-sm" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="btn-lg w-full sm:w-auto">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>
    @if (app()->environment('local'))
        <div class="mt-6 rounded-xl bg-paper p-3 text-xs leading-relaxed text-ink-600">
            <b>Akun demo</b> (password: <code>password</code>):<br>
            <span class="font-mono">admin@feedformulation.test</span><br><span class="font-mono">nutrisionis@feedformulation.test</span><br><span class="font-mono">mahasiswa@feedformulation.test</span>
        </div>
    @endif
</x-guest-layout>
