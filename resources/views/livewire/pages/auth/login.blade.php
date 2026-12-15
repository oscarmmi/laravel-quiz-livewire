<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="w-full max-w-md">
    <!-- Back Navigation -->
    <div class="mb-2 sm:mb-4">
        <a href="{{ url('/') }}" wire:navigate
            class="inline-flex items-center gap-2 min-h-11 px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-full bg-surface-container-lowest border-2 border-outline-variant/30 text-sm font-bold text-on-surface-variant hover:text-primary hover:border-primary/40 tactile-card transition-all group">
            <span class="material-symbols-outlined text-[18px] transition-transform group-hover:-translate-x-0.5">arrow_back</span>
            Back
        </a>
    </div>

    <!-- Brand Logo Entrance -->
    <div class="relative mb-3 flex items-center justify-center gap-2 sm:mb-8 sm:flex-col sm:gap-0">
        <a href="{{ url('/') }}" wire:navigate
            class="size-9 shrink-0 sm:size-24 sm:mb-4 drop-shadow-xl animate-bounce transition-transform duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)]"
            style="animation-duration: 3s;"
            x-on:mouseenter="$el.style.animationPlayState = 'paused'; $el.style.transform = 'scale(1.1) rotate(5deg)';"
            x-on:mouseleave="$el.style.animationPlayState = 'running'; $el.style.transform = 'scale(1) rotate(0deg)';">
            <x-application-logo class="w-full h-full" />
        </a>
        <div class="bg-surface-container-lowest tactile-card rounded-lg px-4 py-1.5 sm:px-6 sm:py-3 relative">
            <h1 class="font-display font-extrabold text-lg sm:text-xl tracking-tight text-primary">Welcome Back!</h1>
            <div class="absolute -top-2 left-1/2 hidden sm:block -translate-x-1/2 w-4 h-4 bg-surface-container-lowest rotate-45 border-l border-t border-outline-variant/20">
            </div>
        </div>
    </div>

    <!-- Session Status & Social Auth Errors -->
    <x-auth-session-status class="mb-2 sm:mb-4" :status="session('status')" />
    @if ($errors->has('email'))
        <div class="mb-4 rounded-lg border-2 border-error/25 bg-error-container/15 px-4 py-3 text-sm font-semibold text-error">
            {{ $errors->first('email') }}
        </div>
    @endif

    <!-- Login Card -->
    <section class="bg-surface-container-lowest rounded-lg p-4 sm:p-8 tactile-card border-2 border-outline-variant/10">
        <form wire:submit="login" class="space-y-3 sm:space-y-6">
            <!-- Email Field -->
            <div class="space-y-1 sm:space-y-2" x-data="{ focused: false }">
                <label class="font-label font-bold text-on-surface-variant flex items-center gap-2 transition-colors"
                    :class="focused && 'text-secondary'"
                    for="email">
                    <span class="material-symbols-outlined text-[20px]">mail</span>
                    EMAIL
                </label>
                <input wire:model="form.email" id="email" type="email" name="email"
                    required autocomplete="username"
                    placeholder="Enter your email"
                    x-on:focus="focused = true"
                    x-on:blur="focused = false"
                    class="w-full bg-surface-container-low border-2 border-outline-variant/40 rounded-lg px-3 py-2 text-base sm:px-4 sm:py-4 focus:outline-none focus:border-secondary focus:ring-0 transition-all font-medium" />
                <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
            </div>

            <!-- Password Field -->
            <div class="space-y-1 sm:space-y-2" x-data="{ focused: false }">
                <div class="flex justify-between items-center">
                    <label class="font-label font-bold text-on-surface-variant flex items-center gap-2 transition-colors"
                        :class="focused && 'text-secondary'"
                        for="password">
                        <span class="material-symbols-outlined text-[20px]">lock</span>
                        PASSWORD
                    </label>
                    @if (Route::has('password.request'))
                        <a class="font-label font-bold text-secondary hover:text-secondary-dim transition-colors"
                            href="{{ route('password.request') }}" wire:navigate>
                            FORGOT?
                        </a>
                    @endif
                </div>
                <input wire:model="form.password" id="password" type="password" name="password"
                    required autocomplete="current-password"
                    placeholder="Enter your password"
                    x-on:focus="focused = true"
                    x-on:blur="focused = false"
                    class="w-full bg-surface-container-low border-2 border-outline-variant/40 rounded-lg px-3 py-2 text-base sm:px-4 sm:py-4 focus:outline-none focus:border-secondary focus:ring-0 transition-all font-medium" />
                <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
            </div>

            <!-- Remember Me -->
            <div class="block">
                <label for="remember" class="inline-flex items-center cursor-pointer select-none">
                    <input wire:model="form.remember" id="remember" type="checkbox"
                        class="rounded border-outline-variant/40 text-primary shadow-sm focus:ring-primary" name="remember">
                    <span class="ms-2 text-sm text-on-surface-variant font-medium">{{ __('Remember me') }}</span>
                </label>
            </div>

            <!-- Primary Login Action -->
            <button type="submit"
                class="w-full bg-primary text-on-primary font-display font-extrabold min-h-11 py-2 text-base sm:py-4 sm:text-lg rounded-xl tactile-button-primary hover:bg-primary-dim transition-all uppercase tracking-wider">
                LOG IN
            </button>

            <!-- Divider -->
            <div class="flex items-center gap-3 sm:gap-4">
                <div class="h-[2px] flex-1 bg-outline-variant/20"></div>
                <span class="font-label font-bold text-outline">OR</span>
                <div class="h-[2px] flex-1 bg-outline-variant/20"></div>
            </div>

            <!-- Social Login (Google) -->
            <div>
                <a href="{{ route('social.redirect', 'google') }}"
                    class="flex items-center justify-center gap-2 min-h-11 py-2 px-3 text-sm sm:gap-3 sm:py-3.5 sm:px-4 sm:text-base rounded-xl border-2 border-outline-variant/40 bg-surface hover:bg-surface-container-high tactile-card active:translate-y-[2px] active:shadow-[0_2px_0_0_rgba(174,173,172,0.4)] transition-all font-bold text-on-surface-variant">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.55-.2-2.27H12v4.3h6.44a5.5 5.5 0 0 1-2.39 3.61v3h3.87c2.26-2.08 3.57-5.15 3.57-8.64Z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.96-1.07 7.95-2.91l-3.87-3c-1.07.72-2.45 1.15-4.08 1.15-3.14 0-5.8-2.12-6.75-4.97H1.25v3.1A12 12 0 0 0 12 24Z"/>
                        <path fill="#FBBC05" d="M5.25 14.27a7.2 7.2 0 0 1 0-4.54v-3.1H1.25a12 12 0 0 0 0 10.74l4-3.1Z"/>
                        <path fill="#EA4335" d="M12 4.76c1.76 0 3.34.61 4.59 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.25 6.63l4 3.1c.95-2.85 3.61-4.97 6.75-4.97Z"/>
                    </svg>
                    CONTINUE WITH GOOGLE
                </a>
            </div>
        </form>
    </section>

    <!-- Footer Link -->
    <p class="mt-4 text-center text-sm sm:mt-8 sm:text-base font-medium text-on-surface-variant">
        Don't have an account?
        <a class="text-primary font-bold hover:underline decoration-2 underline-offset-4" href="{{ route('register') }}" wire:navigate>Sign up</a>
    </p>

    <!-- Visual Accents -->
    <div class="fixed bottom-10 left-10 hidden lg:block opacity-20 pointer-events-none">
        <span class="material-symbols-outlined text-[80px] text-primary" style="font-variation-settings: 'FILL' 1;">code</span>
    </div>
    <div class="fixed top-10 right-10 hidden lg:block opacity-20 pointer-events-none">
        <span class="material-symbols-outlined text-[80px] text-secondary" style="font-variation-settings: 'FILL' 1;">rocket_launch</span>
    </div>
</div>
