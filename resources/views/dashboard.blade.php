<x-app-layout>
    <div class="mx-auto max-w-7xl px-4 pb-10 pt-5 sm:px-6 sm:pb-14 sm:pt-9 lg:px-8">
        <h1 class="mb-4 font-display text-3xl font-black tracking-tight text-on-surface sm:mb-6 sm:text-4xl">{{ __('Practice') }}</h1>

        @if (session('status'))
            <div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">
                {{ session('status') }}
            </div>
        @endif

        <section aria-labelledby="custom-quiz-title" class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-3 rounded-2xl bg-teal-950 p-3.5 text-white sm:mb-8 sm:p-5">
            <div class="flex min-w-0 flex-1 basis-44 items-center gap-3">
                <span aria-hidden="true" class="material-symbols-outlined flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-xl text-teal-200">tune</span>
                <div class="min-w-0">
                    <h2 id="custom-quiz-title" class="font-display text-base font-extrabold leading-tight">{{ __('Custom quiz') }}</h2>
                    <p class="mt-1 text-xs leading-snug text-teal-100 sm:text-sm">{{ __('Choose what you want to practice.') }}</p>
                </div>
            </div>
            <button type="button" x-data x-on:click="$dispatch('open-modal', 'custom-test-creator')"
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-1.5 rounded-xl bg-teal-200 px-3.5 text-sm font-extrabold text-teal-950 hover:bg-teal-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none">add</span>
                {{ __('Create quiz') }}
            </button>
        </section>

        <x-modal name="custom-test-creator" maxWidth="lg" focusable>
            <div class="flex items-center justify-between gap-2 border-b border-teal-100 bg-teal-50 px-4 py-2 sm:px-6">
                <h2 class="font-display text-lg font-extrabold text-teal-950">{{ __('Create Custom Test') }}</h2>
                <button type="button" aria-label="{{ __('Close') }}" x-on:click="$dispatch('close')"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl text-teal-950 hover:bg-teal-100">
                    <span aria-hidden="true" class="material-symbols-outlined text-xl">close</span>
                </button>
            </div>
            <div class="p-4 sm:p-6">
                @livewire('custom-test-creator')
            </div>
        </x-modal>

        <section aria-labelledby="available-quizzes">
            <h2 id="available-quizzes" class="mb-3 font-display text-xl font-extrabold tracking-tight text-on-surface sm:text-2xl">
                {{ $showArchived ? __('Archived Quizzes') : __('Available Quizzes') }}
            </h2>

            <nav aria-label="{{ __('Quiz lists') }}" class="mb-4 grid grid-cols-2 gap-1 rounded-2xl bg-slate-200/75 p-1 sm:max-w-sm">
                @php($tabClass = 'inline-flex min-h-11 min-w-0 items-center justify-center gap-1.5 rounded-xl px-2 text-sm font-extrabold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2')
                @php($activeTabClass = 'bg-white text-teal-950 shadow-sm')
                @php($inactiveTabClass = 'text-slate-700 hover:bg-white/60')
                <a href="{{ route('dashboard') }}" @if(!$showArchived) aria-current="page" @endif
                    class="{{ $tabClass }} {{ $showArchived ? $inactiveTabClass : $activeTabClass }}">
                    {{ __('Available') }}
                    <span class="rounded-full bg-slate-100 px-1.5 text-xs tabular-nums">{{ $quizzes->count() }}</span>
                </a>
                <a href="{{ route('dashboard', ['tab' => 'archived']) }}" @if($showArchived) aria-current="page" @endif
                    class="{{ $tabClass }} {{ $showArchived ? $activeTabClass : $inactiveTabClass }}">
                    {{ __('Archived') }}
                    <span class="rounded-full bg-slate-100 px-1.5 text-xs tabular-nums">{{ $archivedQuizzes->count() }}</span>
                </a>
            </nav>

            <div class="grid gap-3 sm:grid-cols-2 sm:gap-5 lg:grid-cols-3">
                @forelse(($showArchived ? $archivedQuizzes : $quizzes) as $quiz)
                    <article class="flex min-w-0 flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm sm:gap-4 sm:p-5">
                        <div class="flex flex-1 items-start gap-3">
                            <span aria-hidden="true" class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-800 sm:size-12">
                                <span class="material-symbols-outlined text-2xl leading-none">quiz</span>
                            </span>
                            <div class="min-w-0">
                                <p class="mb-1 text-xs font-extrabold text-emerald-800">
                                    {{ trans_choice(':count question|:count questions', $quiz->questions_count) }}
                                </p>
                                <h3 class="break-words font-display text-lg font-extrabold leading-tight text-on-surface sm:text-xl">
                                    {{ $quiz->title }}
                                </h3>
                                @if(filled($quiz->description))
                                    <p class="mt-1.5 line-clamp-3 break-words text-sm leading-relaxed text-on-surface-variant">{{ $quiz->description }}</p>
                                @endif
                                @if($showArchived)
                                    <p class="mt-2 text-xs text-on-surface-variant">
                                        {{ __('Completed on :date', ['date' => $quiz->tests->first()->completed_at->locale(app()->getLocale())->isoFormat('LL')]) }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <livewire:take-quiz-button
                            :quiz-id="$quiz->id"
                            :questions-count="$quiz->questions_count"
                            :existing-test="$quiz->tests->first()"
                            :user-tests="$quiz->tests"
                            :key="'take-quiz-'.$quiz->id"
                        />
                    </article>
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-6 text-center sm:p-8">
                        <span aria-hidden="true" class="material-symbols-outlined mb-2 text-3xl text-primary">quiz</span>
                        <h3 class="font-display text-lg font-extrabold text-on-surface">{{ $showArchived ? __('No Archived Quizzes') : __('No Quizzes Available') }}</h3>
                        <p class="mt-1 text-sm text-on-surface-variant">
                            {{ $showArchived ? __('Quizzes you completed more than six months ago appear here.') : __('There are currently no quizzes available to take.') }}
                        </p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
