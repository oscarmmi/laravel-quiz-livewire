<div class="py-6 sm:py-12">
    @php
        $isPractice = $test === null;
    @endphp
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        @if($isSubmitted)
            <div class="bg-white rounded-lg p-8 sm:p-10 tactile-card border-4 border-outline-variant/20 text-center">
                <div class="mb-5 inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary text-on-primary shadow-[0_4px_0_0_#296700]">
                    <span class="material-symbols-outlined text-3xl" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                </div>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-on-surface mb-2">{{ $isPractice ? __('Practice Completed!') : __('Quiz Completed!') }}</h2>
                <p class="text-on-surface-variant mb-6">{{ $isPractice ? __('Practice does not count toward the leaderboard.') : __('You have successfully finished the quiz.') }}</p>

                @unless($isPractice)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-lg mx-auto mb-8">
                        <div class="bg-primary-container/25 rounded-2xl p-5 border-2 border-primary/25">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-primary">Your Score</p>
                            <p class="text-4xl sm:text-5xl font-black text-primary mt-2 tabular-nums">{{ $score }}%</p>
                            @if($bestScore !== null && $bestScore > $score)
                                <p class="mt-2 text-xs font-extrabold text-primary/80">
                                    {{ __('Best score') }}: {{ $bestScore }}%
                                </p>
                            @endif
                        </div>
                        <div class="bg-secondary-container/25 rounded-2xl p-5 border-2 border-secondary/25">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-secondary">Time Taken</p>
                            <p class="text-4xl sm:text-5xl font-black text-secondary mt-2 tabular-nums">{{ $this->formattedTimeSpent }}</p>
                        </div>
                    </div>
                @endunless

                <div class="flex flex-wrap items-center justify-center gap-3">
                    @unless($isPractice)
                        <button type="button" wire:click="retake" wire:loading.attr="disabled" wire:target="retake"
                            class="inline-flex items-center gap-2 px-7 py-3.5 bg-secondary text-white rounded-full font-bold text-sm shadow-[0_4px_0_0_#003852] hover:bg-secondary-dim transition-all disabled:opacity-70">
                            <span class="material-symbols-outlined text-lg">replay</span>
                            <span wire:loading.remove wire:target="retake">{{ __('Retake Quiz') }}</span>
                            <span wire:loading wire:target="retake">{{ __('Starting...') }}</span>
                        </button>
                    @endunless

                    <a href="{{ route('dashboard') }}" wire:navigate
                        class="inline-flex items-center gap-2 px-8 py-3.5 bg-primary text-on-primary rounded-full font-bold text-sm tactile-button-primary transition-all">
                        <span>Back to Dashboard</span>
                        <span class="material-symbols-outlined text-lg">arrow_forward</span>
                    </a>
                </div>
            </div>
            @unless($isPractice)
                <section class="mt-6 space-y-3" aria-labelledby="answer-review">
                    <h2 id="answer-review" class="font-display text-xl font-extrabold text-on-surface">{{ __('Review answers') }}</h2>
                    @foreach($quiz->questions as $question)
                        @include('livewire.quiz.explanation', [
                            'options' => $orderedOptions($question),
                            'heading' => $loop->iteration.'. '.$question->question_text,
                        ])
                    @endforeach
                </section>
            @endunless
        @else
            <div class="mb-4">
                <p class="mb-1 text-xs font-extrabold uppercase tracking-wide text-secondary">
                    {{ $isPractice ? __('Practice with explanations') : __('Official test') }}
                </p>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-on-surface tracking-tight">{{ $quiz->title }}</h2>
                @if($quiz->description)
                    <p class="mt-1.5 text-sm sm:text-base text-on-surface-variant">{{ $quiz->description }}</p>
                @endif
            </div>

            <div
                x-data="{
                    step: {{ $currentStep }},
                    total: {{ $quiz->questions->count() }},
                    sliding: false,
                    elapsed: {{ $timeSpent }},
                    lastSynced: {{ $timeSpent }},
                    paused: false,
                    timerId: null,
                    onVisibilityChange: null,
                    onPageHide: null,
                    practice: @js($isPractice),
                    answerSave: Promise.resolve(),
                    saveAnswer(questionId, optionId, checked) {
                        if (!this.practice) {
                            this.answerSave = this.answerSave.then(() => $wire.recordAnswer(questionId, optionId, checked));
                        }
                    },
                    get progress() {
                        return this.total > 0 ? ((this.step + 1) / this.total) * 100 : 0;
                    },
                    formatTime(totalSeconds) {
                        const s = Math.max(0, Math.floor(totalSeconds));
                        const hrs = Math.floor(s / 3600);
                        const mins = Math.floor((s % 3600) / 60);
                        const secs = s % 60;
                        const pad = (n) => String(n).padStart(2, '0');
                        return hrs > 0 ? `${hrs}:${pad(mins)}:${pad(secs)}` : `${pad(mins)}:${pad(secs)}`;
                    },
                    flushTime() {
                        if (!this.practice && this.elapsed > this.lastSynced) {
                            this.lastSynced = this.elapsed;
                            return $wire.syncTimeSpent(this.elapsed);
                        }
                    },
                    init() {
                        this.paused = document.hidden;
                        this.timerId = setInterval(() => {
                            if (!this.paused) {
                                this.elapsed++;
                                if (this.elapsed - this.lastSynced >= 10) {
                                    this.flushTime();
                                }
                            }
                        }, 1000);

                        this.onVisibilityChange = () => {
                            if (document.hidden) {
                                this.paused = true;
                                this.flushTime();
                            } else {
                                this.paused = false;
                            }
                        };
                        this.onPageHide = () => {
                            this.paused = true;
                            this.flushTime();
                        };

                        document.addEventListener('visibilitychange', this.onVisibilityChange);
                        window.addEventListener('pagehide', this.onPageHide);
                        window.addEventListener('beforeunload', this.onPageHide);
                    },
                    destroy() {
                        this.paused = true;
                        this.flushTime();
                        if (this.timerId) clearInterval(this.timerId);
                        if (this.onVisibilityChange) document.removeEventListener('visibilitychange', this.onVisibilityChange);
                        if (this.onPageHide) {
                            window.removeEventListener('pagehide', this.onPageHide);
                            window.removeEventListener('beforeunload', this.onPageHide);
                        }
                    },
                    goTo(target) {
                        if (target < 0 || target >= this.total || this.sliding) return;
                        this.sliding = true;
                        this.lastSynced = this.elapsed;
                        if (!this.practice) $wire.setStep(target, this.elapsed);
                        setTimeout(() => {
                            this.step = target;
                            this.sliding = false;
                        }, 180);
                    }
                }"
                class="bg-white rounded-lg p-6 sm:p-8 tactile-card border-4 border-outline-variant/20 overflow-hidden"
            >
                @foreach($quiz->questions as $index => $question)
                    @php
                        $indexedOptions = $orderedOptions($question);
                        $savedSingle = isset($answers[$question->id]) && !is_array($answers[$question->id])
                            ? (int) $answers[$question->id]
                            : null;
                        $savedMulti = isset($answers[$question->id]) && is_array($answers[$question->id])
                            ? $answers[$question->id]
                            : (object) [];
                    @endphp

                    <div
                        wire:key="quiz-question-{{ $question->id }}"
                        x-show="step === {{ $index }}"
                        x-cloak
                        x-data="{ selectedOption: @js($savedSingle), selectedMulti: @js($savedMulti) }"
                    >
                        <!-- Header: Category Pills + Progress Bar + Counter -->
                        <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-3 sm:gap-4 mb-6">
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @forelse($question->categories as $category)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-secondary-container/40 text-secondary font-bold text-xs uppercase tracking-wider">
                                        {{ $category->name }}
                                    </span>
                                @empty
                                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-secondary-container/40 text-secondary font-bold text-xs uppercase tracking-wider">
                                        Quiz
                                    </span>
                                @endforelse

                                @if($question->version)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-tertiary-container/45 text-on-tertiary-fixed font-bold text-xs">
                                        <span class="material-symbols-outlined text-sm">sell</span>
                                        {{ $question->version }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex-1 min-w-[120px] h-3.5 bg-surface-container rounded-full overflow-hidden">
                                <div
                                    class="bg-tertiary-container h-full rounded-full transition-all duration-700 ease-out"
                                    :style="`width: ${progress}%`"
                                ></div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-low border-2 border-outline-variant/25 text-on-surface font-extrabold text-xs tabular-nums transition-opacity"
                                    :class="paused ? 'opacity-60' : ''"
                                    title="Elapsed time (pauses automatically when you leave)"
                                >
                                    <span class="material-symbols-outlined text-sm text-primary" :class="paused ? '' : 'animate-pulse'">timer</span>
                                    <span x-text="formatTime(elapsed)"></span>
                                </span>
                                <span class="text-xs font-extrabold text-on-surface-variant tabular-nums" x-text="`${step + 1}/${total}`"></span>
                            </div>
                        </div>

                        <!-- Sliding Question Body -->
                        <div
                            class="transition-all duration-300 ease-in-out"
                            :class="sliding ? '-translate-x-8 opacity-0' : 'translate-x-0 opacity-100'"
                        >
                            <h3 class="text-xl sm:text-2xl font-extrabold text-on-surface mb-5 leading-snug">
                                {{ $question->question_text }}
                            </h3>

                            @if($question->code_snippet)
                                <div class="mb-5 rounded-2xl overflow-hidden border-2 border-outline-variant/20">
                                    <pre class="!p-4 !m-0 overflow-x-auto text-sm"><code>{{ $question->code_snippet }}</code></pre>
                                </div>
                            @endif

                            @if($isPractice)
                                @include('livewire.quiz.explanation', [
                                    'options' => $indexedOptions,
                                    'heading' => __('Show answer and explanation'),
                                ])
                            @endif

                            <!-- Options / Inputs -->
                            @if($question->type === \App\Enums\QuestionType::SingleLine)
                                <div class="mb-6">
                                    <input
                                        type="text"
                                        wire:model="answers.{{ $question->id }}"
                                        class="w-full px-5 py-3.5 rounded-2xl border-2 border-outline-variant/30 bg-surface-container-low/50 text-on-surface font-medium focus:border-secondary focus:ring-secondary focus:bg-white transition-all"
                                        placeholder="Type your answer here..."
                                    />
                                </div>
                            @elseif($question->type === \App\Enums\QuestionType::MultiLine)
                                <div class="mb-6">
                                    <textarea
                                        wire:model="answers.{{ $question->id }}"
                                        rows="4"
                                        class="w-full px-5 py-3.5 rounded-2xl border-2 border-outline-variant/30 bg-surface-container-low/50 text-on-surface font-medium focus:border-secondary focus:ring-secondary focus:bg-white transition-all"
                                        placeholder="Type your detailed answer here..."
                                    ></textarea>
                                </div>
                            @elseif($question->type === \App\Enums\QuestionType::UniqueAnswer)
                                <div class="space-y-3 mb-6">
                                    @foreach($indexedOptions as $optIndex => $option)
                                        @php $letter = chr(65 + $optIndex); @endphp
                                        <label
                                            class="relative w-full px-5 py-3.5 rounded-lg border-2 font-bold flex items-center gap-3 select-none cursor-pointer focus-within:outline focus-within:outline-2 focus-within:outline-offset-2"
                                            :class="selectedOption === {{ $option->id }}
                                                ? 'border-secondary-dim bg-secondary text-white shadow-[0_3px_0_0_#003852]'
                                                : 'border-outline-variant/30 bg-surface-container-low/50 text-on-surface shadow-[0_3px_0_0_rgba(174,173,172,0.35)] hover:border-secondary/50 hover:bg-secondary-container/20'"
                                        >
                                            <input
                                                type="radio"
                                                :checked="selectedOption === {{ $option->id }}"
                                                x-on:change="selectedOption = {{ $option->id }}; saveAnswer({{ $question->id }}, {{ $option->id }}, true)"
                                                name="question_{{ $question->id }}"
                                                value="{{ $option->id }}"
                                                class="sr-only inset-y-1/2 left-4"
                                            />
                                            <span class="leading-snug">
                                                <span class="mr-1.5" :class="selectedOption === {{ $option->id }} ? 'text-secondary-container' : 'text-primary'">{{ $letter }}.</span>
                                                {{ $option->text }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @elseif($question->type === \App\Enums\QuestionType::MultiAnswer)
                                <div class="space-y-3 mb-6">
                                    @foreach($indexedOptions as $optIndex => $option)
                                        @php $letter = chr(65 + $optIndex); @endphp
                                        <label
                                            class="relative w-full px-5 py-3.5 rounded-lg border-2 font-bold flex items-center gap-3 select-none cursor-pointer focus-within:outline focus-within:outline-2 focus-within:outline-offset-2"
                                            :class="selectedMulti[{{ $option->id }}]
                                                ? 'border-secondary-dim bg-secondary text-white shadow-[0_3px_0_0_#003852]'
                                                : 'border-outline-variant/30 bg-surface-container-low/50 text-on-surface shadow-[0_3px_0_0_rgba(174,173,172,0.35)] hover:border-secondary/50 hover:bg-secondary-container/20'"
                                        >
                                            <input
                                                type="checkbox"
                                                :checked="!!selectedMulti[{{ $option->id }}]"
                                                x-on:change="selectedMulti[{{ $option->id }}] = $event.target.checked; saveAnswer({{ $question->id }}, {{ $option->id }}, $event.target.checked)"
                                                value="{{ $option->id }}"
                                                class="sr-only inset-y-1/2 left-4"
                                            />
                                            <span class="leading-snug">
                                                <span class="mr-1.5" :class="selectedMulti[{{ $option->id }}] ? 'text-secondary-container' : 'text-primary'">{{ $letter }}.</span>
                                                {{ $option->text }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach

                <!-- Navigation Footer -->
                <div class="mt-6 pt-6 border-t-2 border-outline-variant/20 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('dashboard') }}"
                            x-on:click.prevent="paused = true; await answerSave; await flushTime(); Livewire.navigate($el.href)"
                            class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-surface-container-low border-2 border-outline-variant/30 text-on-surface-variant font-bold text-xs uppercase tracking-wider hover:bg-surface-container transition-all">
                            {{ $isPractice ? __('Exit practice') : __('Save & Exit') }}
                        </a>
                        <button
                            type="button"
                            x-show="step > 0"
                            x-on:click="goTo(step - 1)"
                            x-cloak
                            class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-surface-container border-2 border-outline-variant/30 text-on-surface font-bold text-xs uppercase tracking-wider hover:bg-surface-container-high transition-all"
                        >
                            <span class="material-symbols-outlined text-base">arrow_back</span>
                            <span>Back</span>
                        </button>
                    </div>

                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            x-show="step < (total - 1)"
                            x-on:click.prevent="goTo(step + 1)"
                            class="inline-flex items-center gap-1.5 px-7 py-2.5 rounded-full bg-primary text-on-primary font-bold text-xs uppercase tracking-wider tactile-button-primary transition-all"
                        >
                            <span>Next</span>
                            <span class="material-symbols-outlined text-base">arrow_forward</span>
                        </button>

                        <div x-show="step >= (total - 1)" x-cloak>
                            <button
                                type="button"
                                x-on:click="practice ? $wire.submit() : $dispatch('open-modal', 'confirm-submit')"
                                class="inline-flex items-center gap-1.5 px-7 py-2.5 rounded-full bg-primary text-on-primary font-bold text-xs uppercase tracking-wider tactile-button-primary transition-all"
                            >
                                <span>{{ $isPractice ? __('Finish practice') : __('Submit Quiz') }}</span>
                                <span class="material-symbols-outlined text-base">check</span>
                            </button>
                        </div>
                    </div>
                </div>

                <x-modal name="confirm-submit" :show="false">
                    <div class="p-6">
                        <h3 class="text-lg font-extrabold text-on-surface">
                            Submit Quiz?
                        </h3>
                        <p class="mt-2 text-sm text-on-surface-variant">
                            Are you sure you want to submit your quiz? Once submitted, you cannot change your answers.
                        </p>
                        <div class="mt-6 flex justify-end gap-3">
                            <x-secondary-button x-on:click="$dispatch('close-modal', 'confirm-submit')">
                                Cancel
                            </x-secondary-button>
                            <x-primary-button x-on:click="paused = true; $dispatch('close-modal', 'confirm-submit'); await answerSave; $wire.submit(elapsed)">
                                Confirm Submit
                            </x-primary-button>
                        </div>
                    </div>
                </x-modal>
            </div>
        @endif
    </div>
</div>
