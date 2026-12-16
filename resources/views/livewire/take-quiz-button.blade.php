<?php

use App\Models\Quiz;
use App\Models\Test;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new class extends Component {
    #[Locked]
    public int $quizId;
    public int $questionsCount = 0;
    public ?int $inProgressTestId = null;
    public int $inProgressStep = 0;
    public ?int $bestTestId = null;
    public ?int $bestResult = null;
    public int $completedAttempts = 0;

    public function mount(
        int $quizId,
        int $questionsCount = 0,
        ?Test $existingTest = null,
        ?Collection $userTests = null,
    ): void {
        $this->quizId = $quizId;
        $this->questionsCount = $questionsCount;

        $tests = $userTests ?? Test::query()
            ->where('user_id', auth()->id())
            ->where('quiz_id', $quizId)
            ->latest('id')
            ->get();

        if ($tests->isEmpty() && $existingTest) {
            $tests = collect([$existingTest]);
        }

        $inProgress = $tests->first(fn (Test $t) => ! $t->isCompleted());
        if ($inProgress) {
            $this->inProgressTestId = $inProgress->id;
            $this->inProgressStep = (int) $inProgress->current_step;
        }

        $completed = $tests->filter(fn (Test $t) => $t->isCompleted());
        $this->completedAttempts = $completed->count();

        if ($completed->isNotEmpty()) {
            $best = $completed
                ->sort(function (Test $a, Test $b) {
                    $resultDiff = (int) $b->result <=> (int) $a->result;
                    if ($resultDiff !== 0) {
                        return $resultDiff;
                    }

                    $timeDiff = (int) ($a->time_spent ?? PHP_INT_MAX) <=> (int) ($b->time_spent ?? PHP_INT_MAX);
                    if ($timeDiff !== 0) {
                        return $timeDiff;
                    }

                    return $b->id <=> $a->id;
                })
                ->first();

            $this->bestTestId = $best->id;
            $this->bestResult = (int) $best->result;
        }
    }

    public function start(): void
    {
        $test = DB::transaction(function () {
            Quiz::availableFor()->has('questions')->lockForUpdate()->findOrFail($this->quizId);

            $inProgress = Test::query()
                ->where('user_id', auth()->id())
                ->where('quiz_id', $this->quizId)
                ->where('status', 'in_progress')
                ->latest('id')
                ->first();

            if ($inProgress) {
                return $inProgress;
            }

            return Test::create([
                'user_id' => auth()->id(),
                'quiz_id' => $this->quizId,
                'status' => 'in_progress',
                'current_step' => 0,
                'result' => 0,
                'ip_address' => request()->ip(),
            ]);
        });

        $this->dispatch('close');

        $this->redirect(route('test.show', ['test' => $test->id], absolute: false), navigate: true);
    }
}; ?>
<div class="mt-auto space-y-2.5">
    @php($actionClass = 'flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border-2 border-b-4 px-3 py-2 text-center text-sm font-extrabold motion-safe:transition active:translate-y-0.5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2')

    @if($bestResult !== null)
        <p class="flex items-center gap-1.5 text-sm font-bold text-emerald-800">
            <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none">emoji_events</span>
            <span>
                {{ __('Best score') }}: {{ $bestResult }}%
                @if($completedAttempts > 1)
                    <span class="font-semibold text-emerald-700/80">({{ trans_choice(':count attempt|:count attempts', $completedAttempts) }})</span>
                @endif
            </span>
        </p>
    @endif

    @if($inProgressTestId)
        @php($currentQuestion = min($inProgressStep + 1, max($questionsCount, 1)))
        <p class="flex items-center gap-1.5 text-sm font-bold text-sky-900">
            <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none">schedule</span>
            {{ __('Question :current of :total', ['current' => $currentQuestion, 'total' => max($questionsCount, 1)]) }}
        </p>
        <a href="{{ route('test.show', ['test' => $inProgressTestId]) }}" wire:navigate
            class="{{ $actionClass }} border-sky-800 bg-sky-700 text-white hover:bg-sky-800">
            {{ __('Continue Quiz') }}
            <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none">arrow_forward</span>
        </a>
        @if($bestTestId)
            <a href="{{ route('test.show', ['test' => $bestTestId]) }}" wire:navigate
                class="{{ $actionClass }} border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100">
                {{ __('View Best Result') }}
            </a>
        @endif
    @elseif($bestTestId)
        <button type="button" wire:click="start" wire:loading.attr="disabled" wire:target="start"
            class="{{ $actionClass }} border-emerald-800 bg-emerald-700 text-white hover:bg-emerald-800 disabled:opacity-70">
            <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none">replay</span>
            <span wire:loading.remove wire:target="start">{{ __('Retake Quiz') }}</span>
            <span wire:loading wire:target="start">{{ __('Starting...') }}</span>
        </button>
        <a href="{{ route('test.show', ['test' => $bestTestId]) }}" wire:navigate
            class="{{ $actionClass }} border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100">
            {{ __('View Best Result') }}
            <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none">arrow_forward</span>
        </a>
    @else
        <button type="button" x-data x-on:click.prevent="$dispatch('open-modal', 'confirm-quiz-creation-{{ $quizId }}')"
            class="{{ $actionClass }} border-emerald-800 bg-emerald-700 text-white hover:bg-emerald-800">
            {{ __('Take Quiz') }}
            <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none">arrow_forward</span>
        </button>

        <x-modal name="confirm-quiz-creation-{{ $quizId }}" maxWidth="lg" focusable>
            <div class="p-6 sm:p-8">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="font-display text-xl font-extrabold tracking-tight text-on-surface">
                            {{ __('Choose a quiz mode') }}
                        </h2>
                        <p class="mt-1 text-sm text-on-surface-variant">
                            {{ __('Pick how you want to take this quiz.') }}
                        </p>
                    </div>
                    <button type="button" x-on:click="$dispatch('close')" aria-label="{{ __('Close') }}"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-on-surface-variant transition-colors hover:bg-surface-container hover:text-on-surface">
                        <span aria-hidden="true" class="material-symbols-outlined text-xl leading-none">close</span>
                    </button>
                </div>

                <div class="mt-6 grid gap-3.5">
                    <a href="{{ route('quiz.practice', ['quiz' => $quizId]) }}" wire:navigate
                        class="group flex items-start gap-4 rounded border-2 border-secondary/25 bg-secondary-container/20 px-5 py-4 text-left transition-all hover:border-secondary hover:bg-secondary-container/35 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary">
                        <span aria-hidden="true" class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-secondary/15 text-secondary">
                            <span class="material-symbols-outlined text-xl leading-none">menu_book</span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-display text-base font-extrabold text-on-secondary-fixed">
                                {{ __('Practice with explanations') }}
                            </span>
                            <span class="mt-1 block text-sm leading-relaxed text-on-secondary-container">
                                {{ __('See the answers and video explanations as you go. Unranked and repeatable.') }}
                            </span>
                        </span>
                        <span aria-hidden="true" class="material-symbols-outlined mt-2 shrink-0 text-xl text-secondary transition-transform group-hover:translate-x-0.5">arrow_forward</span>
                    </a>

                    <button type="button" wire:click="start" wire:loading.attr="disabled" wire:target="start"
                        class="group flex w-full items-start gap-4 rounded border-2 border-primary-dim bg-primary px-5 py-4 text-left text-white shadow-[0_3px_0_0_#1a4700] transition-all hover:bg-primary-dim active:translate-y-0.5 disabled:opacity-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        <span aria-hidden="true" class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15 text-primary-container">
                            <span class="material-symbols-outlined text-xl leading-none">emoji_events</span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span wire:loading.remove wire:target="start" class="block font-display text-base font-extrabold text-white">
                                {{ __('Start official test') }}
                            </span>
                            <span wire:loading wire:target="start" class="block font-display text-base font-extrabold text-white">
                                {{ __('Starting...') }}
                            </span>
                            <span class="mt-1 block text-sm leading-relaxed text-on-primary">
                                {{ __('Ranked attempt. You can retake anytime and your best score is saved.') }}
                            </span>
                        </span>
                        <span aria-hidden="true" class="material-symbols-outlined mt-2 shrink-0 text-xl text-primary-container transition-transform group-hover:translate-x-0.5">arrow_forward</span>
                    </button>
                </div>

                <div class="mt-6 flex justify-end border-t border-outline-variant/25 pt-4">
                    <button type="button" x-on:click="$dispatch('close')"
                        class="inline-flex min-h-10 items-center justify-center rounded-full border-2 border-outline-variant/40 bg-surface-container-low px-5 py-2 text-xs font-extrabold uppercase tracking-wider text-on-surface-variant transition-colors hover:bg-surface-container hover:text-on-surface">
                        {{ __('Cancel') }}
                    </button>
                </div>
            </div>
        </x-modal>
    @endif

    @if($inProgressTestId || $bestTestId)
        <a href="{{ route('quiz.practice', ['quiz' => $quizId]) }}" wire:navigate
            class="{{ $actionClass }} border-sky-200 bg-sky-50 text-sky-950 hover:bg-sky-100">
            {{ __('Practice with explanations') }}
        </a>
    @endif
</div>
