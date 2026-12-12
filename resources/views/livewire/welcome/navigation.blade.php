<nav class="flex shrink-0 items-center gap-1 whitespace-nowrap sm:gap-3">
    @auth
        <a
            href="{{ url('/dashboard') }}"
            class="bg-primary text-on-primary inline-flex min-h-11 items-center px-2 py-1 sm:min-h-0 sm:px-6 sm:py-2 rounded-full font-bold tactile-button-primary uppercase tracking-wide text-xs sm:tracking-widest transition-all active:scale-95"
        >
            Dashboard
        </a>
    @else
        <a
            href="{{ route('login') }}"
            class="text-primary font-bold text-xs uppercase tracking-wide sm:text-sm sm:tracking-widest hover:bg-surface-container-low transition-colors inline-flex min-h-11 items-center px-2 py-1 sm:min-h-0 sm:px-4 sm:py-2 rounded-full"
        >
            Log in
        </a>

        @if (Route::has('register'))
            <a
                href="{{ route('register') }}"
                class="bg-primary text-on-primary inline-flex min-h-11 items-center px-2 py-1 sm:min-h-0 sm:px-6 sm:py-2 rounded-full font-bold tactile-button-primary uppercase tracking-wide text-xs sm:tracking-widest transition-all active:scale-95"
            >
                Register
            </a>
        @endif
    @endauth
</nav>
