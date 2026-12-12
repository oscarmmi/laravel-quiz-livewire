<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Quiz System') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Be+Vietnam+Pro:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="overflow-x-hidden">
        <header class="fixed top-0 w-full z-50 bg-[#f8f6f5]/80 backdrop-blur-md border-b-4 border-outline-variant/20">
            <div class="flex justify-between items-center gap-2 px-3 py-2 sm:px-6 sm:py-4 max-w-7xl mx-auto">
                <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2 sm:gap-3 group">
                    <x-application-logo class="size-7 shrink-0 sm:size-10 transition-transform group-hover:scale-105" />
                    <span class="text-sm sm:text-2xl font-black text-primary tracking-tight">{{ config('app.name', 'Quiz System') }}</span>
                </a>
                @if (Route::has('login'))
                    <livewire:welcome.navigation />
                @endif
            </div>
        </header>

        <main class="pt-16 sm:pt-24">
            <section class="relative overflow-hidden px-4 py-8 sm:px-6 sm:py-16 lg:py-24 max-w-7xl mx-auto">
                <div class="grid lg:grid-cols-2 gap-7 sm:gap-12 items-center">
                    <div class="z-10">
                        <span class="inline-block bg-tertiary-container text-on-tertiary-fixed font-bold px-4 py-1 rounded-full text-xs uppercase tracking-[0.2em] mb-3 sm:mb-6">
                            Technical Interview Practice
                        </span>
                        <h1 class="text-4xl sm:text-5xl lg:text-7xl font-black text-on-surface leading-[1.1] tracking-tight mb-4 sm:mb-8">Prepare for your <span class="text-primary italic">technical interviews</span></h1>
                        <p class="text-base sm:text-xl text-on-surface-variant leading-relaxed mb-5 sm:mb-10 max-w-xl">{{ config('app.name', 'Quiz System') }} is a simple question-and-answer quiz platform to help you review core concepts, test your knowledge, and practice for technical interviews.</p>
                        <div class="flex flex-wrap gap-2 sm:gap-4">
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="bg-primary text-on-primary inline-flex min-h-11 items-center justify-center px-3 py-2 rounded-full font-bold text-sm sm:px-10 sm:py-5 sm:text-lg tactile-button-primary transition-all active:scale-95 text-center">
                                    Start practicing
                                </a>
                            @endif
                            <a href="#how-it-works" class="bg-surface-container-low text-primary inline-flex min-h-11 items-center justify-center px-3 py-2 rounded-full font-bold text-sm sm:px-10 sm:py-5 sm:text-lg tactile-card border-2 border-outline-variant/20 hover:bg-surface-container-high transition-all text-center">
                                How it works
                            </a>
                        </div>
                    </div>
                    <div class="relative">
                        <div class="absolute -top-10 -right-10 w-64 h-64 bg-primary-container/30 rounded-full blur-3xl -z-10"></div>
                        <div class="absolute -bottom-10 -left-10 w-48 h-48 bg-tertiary-container/30 rounded-full blur-3xl -z-10"></div>
                        <div
                            class="relative z-0"
                            x-data="{
                                index: 0,
                                phase: 'idle',
                                sliding: false,
                                timers: [],
                                questions: [
                                    {
                                        category: 'Data Structures',
                                        text: 'Which data structure uses LIFO?',
                                        options: ['A. Queue', 'B. Stack', 'C. Tree'],
                                        correct: 1,
                                        note: 'Stack follows Last-In, First-Out order.'
                                    },
                                    {
                                        category: 'Web & HTTP',
                                        text: 'Which HTTP status code means Not Found?',
                                        options: ['A. 200', 'B. 404', 'C. 500'],
                                        correct: 1,
                                        note: '404 means the requested resource was not found.'
                                    },
                                    {
                                        category: 'Databases',
                                        text: 'Which SQL clause filters grouped rows?',
                                        options: ['A. HAVING', 'B. ORDER BY', 'C. JOIN'],
                                        correct: 0,
                                        note: 'HAVING filters groups created by GROUP BY.'
                                    }
                                ],
                                get current() {
                                    return this.questions[this.index];
                                },
                                get progress() {
                                    const base = (this.index / this.questions.length) * 100;
                                    const step = (1 / this.questions.length) * 100;
                                    return this.phase === 'correct' ? Math.round(base + step) : Math.round(base + step * 0.35);
                                },
                                init() {
                                    this.runCycle();
                                },
                                destroy() {
                                    this.timers.forEach(t => clearTimeout(t));
                                },
                                schedule(fn, ms) {
                                    this.timers.push(setTimeout(fn, ms));
                                },
                                runCycle() {
                                    this.phase = 'idle';
                                    this.sliding = false;

                                    this.schedule(() => {
                                        this.phase = 'selecting';
                                    }, 1100);

                                    this.schedule(() => {
                                        this.phase = 'correct';
                                    }, 1650);

                                    this.schedule(() => {
                                        this.sliding = true;
                                    }, 3750);

                                    this.schedule(() => {
                                        this.index = (this.index + 1) % this.questions.length;
                                        this.phase = 'idle';
                                        this.sliding = false;
                                        this.runCycle();
                                    }, 4150);
                                }
                            }"
                        >
                            <div class="bg-white rounded-lg p-6 sm:p-8 tactile-card border-4 border-outline-variant/20 overflow-hidden">
                                <div class="flex items-center justify-between gap-4 mb-6">
                                    <span
                                        class="inline-flex items-center px-3 py-1 rounded-full bg-secondary-container/40 text-secondary font-bold text-xs uppercase tracking-wider"
                                        x-text="current.category"
                                    ></span>
                                    <div class="flex-1 h-3.5 bg-surface-container rounded-full overflow-hidden">
                                        <div
                                            class="bg-tertiary-container h-full rounded-full transition-all duration-700 ease-out"
                                            :style="`width: ${progress}%`"
                                        ></div>
                                    </div>
                                    <span
                                        class="text-xs font-extrabold text-on-surface-variant tabular-nums"
                                        x-text="`${index + 1}/${questions.length}`"
                                    ></span>
                                </div>

                                <div
                                    class="transition-all duration-300 ease-in-out"
                                    :class="sliding ? '-translate-x-8 opacity-0' : 'translate-x-0 opacity-100'"
                                >
                                    <h3
                                        class="text-xl sm:text-2xl font-extrabold text-on-surface mb-6 min-h-[3.5rem] flex items-center"
                                        x-text="current.text"
                                    ></h3>

                                    <div class="space-y-3 mb-6">
                                        <template x-for="(option, i) in current.options" :key="`${index}-${i}`">
                                            <div
                                                class="w-full px-5 py-3.5 rounded-lg border-2 font-bold flex items-center justify-between transition-all duration-200 select-none"
                                                :class="{
                                                    'border-outline-variant/30 bg-surface-container-low/50 text-on-surface shadow-[0_3px_0_0_rgba(174,173,172,0.35)]': !(i === current.correct && (phase === 'selecting' || phase === 'correct')),
                                                    'border-secondary bg-secondary-container/30 text-secondary translate-y-0.5 shadow-[0_1px_0_0_#00628c]': i === current.correct && phase === 'selecting',
                                                    'border-primary bg-primary-container/35 text-primary shadow-[0_3px_0_0_#2a6900]': i === current.correct && phase === 'correct'
                                                }"
                                            >
                                                <span x-text="option"></span>
                                                <span
                                                    x-show="i === current.correct && phase === 'selecting'"
                                                    class="material-symbols-outlined text-secondary text-xl"
                                                >radio_button_checked</span>
                                                <span
                                                    x-show="i === current.correct && phase === 'correct'"
                                                    class="material-symbols-outlined text-primary text-xl"
                                                    style="font-variation-settings: 'FILL' 1;"
                                                >check_circle</span>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="h-16 flex items-center">
                                        <div
                                            x-show="phase === 'correct'"
                                            x-transition:enter="transition ease-out duration-300"
                                            x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                            class="w-full bg-primary-container/25 px-4 py-3 rounded-lg border-2 border-primary/25 flex items-center gap-3"
                                        >
                                            <div class="bg-primary text-on-primary w-8 h-8 rounded-full flex items-center justify-center shrink-0">
                                                <span class="material-symbols-outlined text-base">check</span>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-primary font-extrabold text-sm leading-tight">Correct!</p>
                                                <p class="text-on-surface-variant text-xs truncate" x-text="current.note"></p>
                                            </div>
                                        </div>
                                        <div
                                            x-show="phase !== 'correct'"
                                            class="w-full flex items-center justify-between text-xs font-bold text-on-surface-variant/70 px-1"
                                        >
                                            <span>Interactive quiz preview</span>
                                            <span class="inline-flex items-center gap-1.5">
                                                <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                                                Live demo
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="how-it-works" class="px-4 py-10 sm:px-6 sm:py-20 bg-surface-container-low">
                <div class="max-w-7xl mx-auto">
                    <div class="text-center mb-16">
                        <h2 class="text-3xl lg:text-4xl font-black text-on-surface tracking-tight mb-4">How it helps you prepare</h2>
                        <p class="text-on-surface-variant max-w-2xl mx-auto">Straightforward Q&amp;A quizzes designed to help you review the technical concepts you need for interviews.</p>
                    </div>
                    <div class="grid md:grid-cols-3 gap-8">
                        <div class="bg-surface-container-lowest p-10 rounded-lg tactile-card border-4 border-outline-variant/10 hover:-translate-y-2 transition-transform">
                            <div class="w-16 h-16 bg-primary-container rounded-full flex items-center justify-center mb-6">
                                <span class="material-symbols-outlined text-primary text-3xl" style="font-variation-settings: 'FILL' 1;">quiz</span>
                            </div>
                            <h3 class="text-2xl font-bold mb-4">Q&amp;A Quizzes</h3>
                            <p class="text-on-surface-variant leading-relaxed">Answer focused technical questions across different topics to check what you already know and spot what needs review.</p>
                        </div>
                        <div class="bg-surface-container-lowest p-10 rounded-lg tactile-card border-4 border-outline-variant/10 hover:-translate-y-2 transition-transform">
                            <div class="w-16 h-16 bg-secondary-container rounded-full flex items-center justify-center mb-6">
                                <span class="material-symbols-outlined text-secondary text-3xl" style="font-variation-settings: 'FILL' 1;">tune</span>
                            </div>
                            <h3 class="text-2xl font-bold mb-4">Custom Tests</h3>
                            <p class="text-on-surface-variant leading-relaxed">Create your own practice tests by selecting categories and focusing on the specific subjects you want to study.</p>
                        </div>
                        <div class="bg-surface-container-lowest p-10 rounded-lg tactile-card border-4 border-outline-variant/10 hover:-translate-y-2 transition-transform">
                            <div class="w-16 h-16 bg-tertiary-container rounded-full flex items-center justify-center mb-6">
                                <span class="material-symbols-outlined text-on-tertiary-container text-3xl" style="font-variation-settings: 'FILL' 1;">leaderboard</span>
                            </div>
                            <h3 class="text-2xl font-bold mb-4">Track Your Results</h3>
                            <p class="text-on-surface-variant leading-relaxed">Review your scores after each quiz and follow your progress alongside other participants on the leaderboard.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="px-4 py-10 sm:px-6 sm:py-20 lg:py-32 overflow-hidden">
                <div class="max-w-7xl mx-auto flex flex-col lg:flex-row items-center gap-16">
                    <div class="w-full lg:w-1/2">
                        <h2 class="text-4xl lg:text-5xl font-black text-on-surface mb-8 leading-tight">A simple interface to <span class="text-secondary">stay focused</span></h2>
                        <ul class="space-y-6">
                            <li class="flex items-start gap-4">
                                <div class="mt-1 bg-primary-container p-1 rounded-full">
                                    <span class="material-symbols-outlined text-primary text-xl">check</span>
                                </div>
                                <div>
                                    <h4 class="font-bold text-lg">Organized by Category</h4>
                                    <p class="text-on-surface-variant">Take existing quizzes or build custom sessions around the technical topics you want to practice.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-4">
                                <div class="mt-1 bg-primary-container p-1 rounded-full">
                                    <span class="material-symbols-outlined text-primary text-xl">check</span>
                                </div>
                                <div>
                                    <h4 class="font-bold text-lg">Clear Feedback</h4>
                                    <p class="text-on-surface-variant">See your results right after completing a quiz so you know which answers were correct and what to review next.</p>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <div class="w-full lg:w-1/2 relative">
                        <div class="relative z-10 bg-white rounded-lg p-6 tactile-card border-4 border-outline-variant/20">
                            <div class="flex items-center justify-between mb-8">
                                <span class="material-symbols-outlined text-outline-variant">close</span>
                                <div class="w-full h-3 bg-surface-container mx-4 rounded-full overflow-hidden">
                                    <div class="bg-tertiary-container h-full w-[65%] rounded-full shadow-[0_0_10px_#fec700]"></div>
                                </div>
                                <div class="flex items-center gap-1 text-primary">
                                    <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">favorite</span>
                                    <span class="font-bold">5</span>
                                </div>
                            </div>
                            <div class="mb-10">
                                <h3 class="text-2xl font-bold mb-6">What is the time complexity of a binary search in the worst case?</h3>
                                <div class="space-y-4">
                                    <button class="w-full text-left p-4 rounded-lg border-2 border-outline-variant/30 hover:border-secondary transition-all flex justify-between items-center group">
                                        <span class="font-medium">A. O(n)</span>
                                        <span class="opacity-0 group-hover:opacity-100 transition-opacity">
                                            <span class="material-symbols-outlined text-secondary">radio_button_checked</span>
                                        </span>
                                    </button>
                                    <button class="w-full text-left p-4 rounded-lg border-4 border-secondary bg-secondary-container/20 flex justify-between items-center">
                                        <span class="font-bold text-secondary">B. O(log n)</span>
                                        <span class="material-symbols-outlined text-secondary">radio_button_checked</span>
                                    </button>
                                    <button class="w-full text-left p-4 rounded-lg border-2 border-outline-variant/30 hover:border-secondary transition-all flex justify-between items-center">
                                        <span class="font-medium">C. O(n²)</span>
                                    </button>
                                </div>
                            </div>
                            <div class="bg-primary-container/20 p-4 rounded-lg border-2 border-primary/20 flex gap-4 items-center">
                                <div class="bg-primary text-on-primary w-10 h-10 rounded-full flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-lg">check_circle</span>
                                </div>
                                <div>
                                    <p class="text-primary font-bold text-sm">Correct answer</p>
                                    <p class="text-on-surface-variant text-xs">By dividing the search space in half at each step, binary search runs in O(log n) time.</p>
                                </div>
                            </div>
                        </div>
                        <div class="absolute -top-6 -right-6 w-32 h-32 bg-primary/10 rounded-full -z-10 animate-pulse"></div>
                        <div class="absolute -bottom-6 -left-6 w-24 h-24 bg-tertiary/10 rounded-full -z-10"></div>
                    </div>
                </div>
            </section>

            <section class="relative px-4 py-12 sm:px-6 sm:py-24 lg:py-32 overflow-hidden bg-surface-container-low">
                <div class="absolute inset-0 -z-10">
                    <div class="absolute top-0 left-0 w-full h-full opacity-5 bg-[radial-gradient(circle_at_2px_2px,_#2a6900_1px,_transparent_0)] bg-[length:40px_40px]"></div>
                </div>
                <div class="max-w-4xl mx-auto text-center">
                    <h2 class="text-4xl lg:text-6xl font-black text-on-surface mb-8 leading-tight">Ready to <span class="text-primary italic">practice?</span></h2>
                    <p class="text-xl text-on-surface-variant mb-12">Create an account to start taking technical interview quizzes and track your results at your own pace.</p>
                    <div class="flex flex-col sm:flex-row justify-center gap-6">
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="bg-primary text-on-primary min-h-11 px-5 py-2.5 rounded-full font-bold text-base sm:px-12 sm:py-6 sm:text-xl tactile-button-primary transition-all active:scale-95 flex items-center justify-center gap-3 group">
                                Get started
                                <span class="material-symbols-outlined group-hover:translate-x-1 transition-transform">arrow_forward</span>
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        </main>

        <footer class="bg-surface-container-low border-t-4 border-outline-variant/10 py-12 px-6">
            <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center gap-8">
                <div class="flex flex-col items-center md:items-start gap-4">
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                        <x-application-logo class="h-8 w-8" />
                        <span class="text-sm sm:text-2xl font-black text-primary tracking-tight">{{ config('app.name', 'Quiz System') }}</span>
                    </a>
                    <p class="text-sm text-on-surface-variant">{{ date('Y') }} {{ config('app.name', 'Quiz System') }}. All rights reserved.</p>
                </div>
                <div class="flex gap-8">
                    <a class="text-sm font-bold text-on-surface-variant hover:text-primary transition-colors" href="#">Terms</a>
                    <a class="text-sm font-bold text-on-surface-variant hover:text-primary transition-colors" href="#">Privacy</a>
                    <a class="text-sm font-bold text-on-surface-variant hover:text-primary transition-colors" href="#">Contact</a>
                </div>
                <div class="flex gap-4">
                    <button class="w-10 h-10 bg-surface-container-lowest rounded-full flex items-center justify-center tactile-card border border-outline-variant/20">
                        <span class="material-symbols-outlined text-on-surface-variant">public</span>
                    </button>
                    <button class="w-10 h-10 bg-surface-container-lowest rounded-full flex items-center justify-center tactile-card border border-outline-variant/20">
                        <span class="material-symbols-outlined text-on-surface-variant">share</span>
                    </button>
                </div>
            </div>
        </footer>

        <script>
            document.querySelectorAll('.tactile-button-primary').forEach(button => {
                button.addEventListener('mouseenter', () => {
                    button.classList.add('scale-105');
                });
                button.addEventListener('mouseleave', () => {
                    button.classList.remove('scale-105');
                });
            });

            const statsCards = document.querySelectorAll('.text-on-primary');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-bounce');
                        setTimeout(() => entry.target.classList.remove('animate-bounce'), 1000);
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.5 });

            statsCards.forEach(card => observer.observe(card));
        </script>
    </body>
</html>
