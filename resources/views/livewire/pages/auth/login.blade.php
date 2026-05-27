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
    <!-- Mascot Entrance -->
    <div class="flex flex-col items-center mb-8 relative">
        <div class="w-32 h-32 mb-4 drop-shadow-xl animate-bounce transition-transform duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)]"
            style="animation-duration: 3s;"
            x-on:mouseenter="$el.style.animationPlayState = 'paused'; $el.style.transform = 'scale(1.1) rotate(5deg)';"
            x-on:mouseleave="$el.style.animationPlayState = 'running'; $el.style.transform = 'scale(1) rotate(0deg)';">
            <img alt="Kinetic Lab Mascot" class="w-full h-full object-contain"
                src="https://lh3.googleusercontent.com/aida-public/AB6AXuDz8FplEuBWoNH5ngoaXi6p5AI4ipkp3h0QfvFWFK7W92VvQqAm6hV3ct5HIz0ee0OG1q9H5SaFkR_C8Ob0l6OQ4Lw4L2R5YfHlllKfs5vf9WszhW0T58ennbyCAhGDOgR1IAzxi04GrHDf92K4sbfPJ2QQZsVP6_z50OnEPov80hK48sXRGcibx9csb5IFOn18lSnuba9JxRlapGA3kaNyU18-XPtEQCSXYATWLY_vi_VB38lAav0wIHCNFcIY4FtqiGbmzz1wTg" />
        </div>
        <div class="bg-surface-container-lowest tactile-card rounded-lg px-6 py-3 relative">
            <h1 class="font-display font-extrabold text-xl tracking-tight text-primary">Welcome Back!</h1>
            <div class="absolute -top-2 left-1/2 -translate-x-1/2 w-4 h-4 bg-surface-container-lowest rotate-45 border-l border-t border-outline-variant/20">
            </div>
        </div>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <!-- Login Card -->
    <section class="bg-surface-container-lowest rounded-lg p-8 tactile-card border-2 border-outline-variant/10">
        <form wire:submit="login" class="space-y-6">
            <!-- Email Field -->
            <div class="space-y-2" x-data="{ focused: false }">
                <label class="font-label font-bold text-on-surface-variant flex items-center gap-2 transition-colors"
                    :class="focused && 'text-secondary'"
                    for="email">
                    <span class="material-symbols-outlined text-[20px]">mail</span>
                    EMAIL
                </label>
                <input wire:model="form.email" id="email" type="email" name="email"
                    required autofocus autocomplete="username"
                    placeholder="Enter your email"
                    x-on:focus="focused = true"
                    x-on:blur="focused = false"
                    class="w-full bg-surface-container-low border-2 border-outline-variant/40 rounded-lg px-4 py-4 focus:outline-none focus:border-secondary focus:ring-0 transition-all font-medium" />
                <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
            </div>

            <!-- Password Field -->
            <div class="space-y-2" x-data="{ focused: false }">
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
                    class="w-full bg-surface-container-low border-2 border-outline-variant/40 rounded-lg px-4 py-4 focus:outline-none focus:border-secondary focus:ring-0 transition-all font-medium" />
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
                class="w-full bg-primary text-on-primary font-display font-extrabold text-lg py-4 rounded-xl tactile-button-primary hover:bg-primary-dim transition-all uppercase tracking-wider">
                LOG IN
            </button>

            <!-- Divider -->
            <div class="flex items-center gap-4 my-8">
                <div class="h-[2px] flex-1 bg-outline-variant/20"></div>
                <span class="font-label font-bold text-outline">OR</span>
                <div class="h-[2px] flex-1 bg-outline-variant/20"></div>
            </div>

            <!-- Social Logins -->
            <div class="space-y-3">
                <a href="{{ route('social.redirect', 'google') }}"
                    class="flex items-center justify-center gap-2 py-3 rounded-xl border-2 border-outline-variant/40 bg-surface hover:bg-surface-container-high tactile-card active:translate-y-[2px] active:shadow-[0_2px_0_0_rgba(174,173,172,0.4)] transition-all font-bold text-on-surface-variant">
                    <img alt="Google" class="w-5 h-5"
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuCF0PHd7THvtVNcC5dOhWcHBP_XZ-BvtJRX4UpFpBhWdGMqocoW70tp0BRuyC8TeVYUfv8KjTEq-ZbIsIlkLNwbGFTRV05y2oCAP6TBPsWE57cSLjieyGPX3UiRPmrYBj6P5tdW3NVPl6w948ZEbyqG7lhtZSNX6kUrnUkRx2qX8MZDNVRnevItnjpaZ6fIjXg5bM5jTN2dx1S2FXvDovxpWzN1qJr1_YRTWRvZ4py1Z3JH208VKIYBmvQ3ZhUIqSjdtI4Jex98RQ" />
                    GOOGLE
                </a>
                <a href="{{ route('social.redirect', 'github') }}"
                    class="flex items-center justify-center gap-2 py-3 rounded-xl border-2 border-outline-variant/40 bg-surface hover:bg-surface-container-high tactile-card active:translate-y-[2px] active:shadow-[0_2px_0_0_rgba(174,173,172,0.4)] transition-all font-bold text-on-surface-variant">
                    <img alt="GitHub" class="w-5 h-5"
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuA4-1yW62gVIRp5gNcArTn7nuhddmh2nxFxEhObw42DZTDiUehDMj7cvU5Rx7xnENbfxUgNkKttVTDc0G9dRAUECQenBAAxc7F8ZIAlOrG8ps670YxRGSP3OHXPFXJwVDX_8yn_mZis0EreZ5nqvoDpPhG7QxH1PJn_iWnzSHtrSh5CPxrlxyPOlpQmsTaxAxJBMGi76zijyPk1xL-2txXyVCew_ejLE_WnvzKwFq07vwlghrJsPxX68oRMtq4DESEOfUnb1lqXjg" />
                    GITHUB
                </a>
                <a href="{{ route('social.redirect', 'facebook') }}"
                    class="flex items-center justify-center gap-2 py-3 rounded-xl border-2 border-outline-variant/40 bg-surface hover:bg-surface-container-high tactile-card active:translate-y-[2px] active:shadow-[0_2px_0_0_rgba(174,173,172,0.4)] transition-all font-bold text-on-surface-variant">
                    <span class="material-symbols-outlined text-[20px]">person</span>
                    FACEBOOK
                </a>
            </div>
        </form>
    </section>

    <!-- Footer Link -->
    <p class="mt-8 text-center font-medium text-on-surface-variant">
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
