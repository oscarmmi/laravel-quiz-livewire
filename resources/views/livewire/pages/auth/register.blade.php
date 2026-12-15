<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered($user = User::create($validated)));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="w-full max-w-md">
    <!-- Back Navigation -->
    <div class="mb-4">
        <a href="{{ url('/') }}" wire:navigate
            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-surface-container-lowest border-2 border-outline-variant/30 text-sm font-bold text-on-surface-variant hover:text-primary hover:border-primary/40 tactile-card transition-all group">
            <span class="material-symbols-outlined text-[18px] transition-transform group-hover:-translate-x-0.5">arrow_back</span>
            Back
        </a>
    </div>

    <!-- Header -->
    <div class="flex flex-col items-center mb-8 text-center">
        <a href="{{ url('/') }}" wire:navigate class="flex items-center gap-3 mb-3 group">
            <x-application-logo class="h-10 w-10 transition-transform group-hover:scale-105" />
            <span class="text-2xl font-black text-primary tracking-tight">{{ config('app.name', 'Quiz System') }}</span>
        </a>
        <div class="bg-surface-container-lowest tactile-card rounded-lg px-6 py-3">
            <h1 class="font-display font-extrabold text-xl tracking-tight text-primary">Create your account</h1>
        </div>
    </div>

    <!-- Register Card -->
    <section class="bg-surface-container-lowest rounded-lg p-8 tactile-card border-2 border-outline-variant/10">
        <!-- Google SSO -->
        <a href="{{ route('social.redirect', 'google') }}"
            class="flex items-center justify-center gap-3 py-3.5 px-4 rounded-xl border-2 border-outline-variant/40 bg-surface hover:bg-surface-container-high tactile-card active:translate-y-[2px] active:shadow-[0_2px_0_0_rgba(174,173,172,0.4)] transition-all font-bold text-on-surface-variant">
            <svg class="w-5 h-5" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.55-.2-2.27H12v4.3h6.44a5.5 5.5 0 0 1-2.39 3.61v3h3.87c2.26-2.08 3.57-5.15 3.57-8.64Z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.96-1.07 7.95-2.91l-3.87-3c-1.07.72-2.45 1.15-4.08 1.15-3.14 0-5.8-2.12-6.75-4.97H1.25v3.1A12 12 0 0 0 12 24Z"/>
                <path fill="#FBBC05" d="M5.25 14.27a7.2 7.2 0 0 1 0-4.54v-3.1H1.25a12 12 0 0 0 0 10.74l4-3.1Z"/>
                <path fill="#EA4335" d="M12 4.76c1.76 0 3.34.61 4.59 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.25 6.63l4 3.1c.95-2.85 3.61-4.97 6.75-4.97Z"/>
            </svg>
            CONTINUE WITH GOOGLE
        </a>

        <!-- Divider -->
        <div class="flex items-center gap-4 my-6">
            <div class="h-[2px] flex-1 bg-outline-variant/20"></div>
            <span class="font-label font-bold text-outline">OR</span>
            <div class="h-[2px] flex-1 bg-outline-variant/20"></div>
        </div>

        <form wire:submit="register" class="space-y-5">
            <!-- Name -->
            <div class="space-y-2" x-data="{ focused: false }">
                <label class="font-label font-bold text-on-surface-variant flex items-center gap-2 transition-colors"
                    :class="focused && 'text-secondary'"
                    for="name">
                    <span class="material-symbols-outlined text-[20px]">person</span>
                    NAME
                </label>
                <input wire:model="name" id="name" type="text" name="name"
                    required autofocus autocomplete="name"
                    placeholder="Enter your name"
                    x-on:focus="focused = true"
                    x-on:blur="focused = false"
                    class="w-full bg-surface-container-low border-2 border-outline-variant/40 rounded-lg px-4 py-3.5 focus:outline-none focus:border-secondary focus:ring-0 transition-all font-medium" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <!-- Email Address -->
            <div class="space-y-2" x-data="{ focused: false }">
                <label class="font-label font-bold text-on-surface-variant flex items-center gap-2 transition-colors"
                    :class="focused && 'text-secondary'"
                    for="email">
                    <span class="material-symbols-outlined text-[20px]">mail</span>
                    EMAIL
                </label>
                <input wire:model="email" id="email" type="email" name="email"
                    required autocomplete="username"
                    placeholder="Enter your email"
                    x-on:focus="focused = true"
                    x-on:blur="focused = false"
                    class="w-full bg-surface-container-low border-2 border-outline-variant/40 rounded-lg px-4 py-3.5 focus:outline-none focus:border-secondary focus:ring-0 transition-all font-medium" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <!-- Password -->
            <div class="space-y-2" x-data="{ focused: false }">
                <label class="font-label font-bold text-on-surface-variant flex items-center gap-2 transition-colors"
                    :class="focused && 'text-secondary'"
                    for="password">
                    <span class="material-symbols-outlined text-[20px]">lock</span>
                    PASSWORD
                </label>
                <input wire:model="password" id="password" type="password" name="password"
                    required autocomplete="new-password"
                    placeholder="Create a password"
                    x-on:focus="focused = true"
                    x-on:blur="focused = false"
                    class="w-full bg-surface-container-low border-2 border-outline-variant/40 rounded-lg px-4 py-3.5 focus:outline-none focus:border-secondary focus:ring-0 transition-all font-medium" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <!-- Confirm Password -->
            <div class="space-y-2" x-data="{ focused: false }">
                <label class="font-label font-bold text-on-surface-variant flex items-center gap-2 transition-colors"
                    :class="focused && 'text-secondary'"
                    for="password_confirmation">
                    <span class="material-symbols-outlined text-[20px]">verified_user</span>
                    CONFIRM PASSWORD
                </label>
                <input wire:model="password_confirmation" id="password_confirmation" type="password" name="password_confirmation"
                    required autocomplete="new-password"
                    placeholder="Repeat your password"
                    x-on:focus="focused = true"
                    x-on:blur="focused = false"
                    class="w-full bg-surface-container-low border-2 border-outline-variant/40 rounded-lg px-4 py-3.5 focus:outline-none focus:border-secondary focus:ring-0 transition-all font-medium" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>

            <!-- Submit -->
            <button type="submit"
                class="w-full bg-primary text-on-primary font-display font-extrabold text-lg py-4 rounded-xl tactile-button-primary hover:bg-primary-dim transition-all uppercase tracking-wider">
                REGISTER
            </button>
        </form>
    </section>

    <!-- Footer Link -->
    <p class="mt-8 text-center font-medium text-on-surface-variant">
        Already have an account?
        <a class="text-primary font-bold hover:underline decoration-2 underline-offset-4" href="{{ route('login') }}" wire:navigate>Log in</a>
    </p>
</div>
