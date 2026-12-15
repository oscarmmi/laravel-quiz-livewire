<?php

use App\Models\Quiz;
use App\Models\Test;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new class extends Component {
    #[Locked]
    public int $quizId;
    public int $questionsCount = 0;
    public ?int $existingTestId = null;
    public ?string $existingStatus = null;
    public int $existingStep = 0;
    public int $existingResult = 0;

    public function mount(int $quizId, int $questionsCount = 0, ?Test $existingTest = null): void
    {
        $this->quizId = $quizId;
        $this->questionsCount = $questionsCount;

        $test = $existingTest ?? Test::query()
            ->where('user_id', auth()->id())
            ->where('quiz_id', $quizId)
            ->latest('id')
            ->first();

        if ($test) {
            $this->existingTestId = $test->id;
            $this->existingStatus = $test->status;
            $this->existingStep = (int) $test->current_step;
            $this->existingResult = (int) $test->result;
        }
    }

    public function start(): void
    {
        $test = DB::transaction(function () {
            Quiz::availableFor()->has('questions')->lockForUpdate()->findOrFail($this->quizId);

            return Test::query()->latest('id')->firstOrCreate(
                ['user_id' => auth()->id(), 'quiz_id' => $this->quizId],
                [
                    'status' => 'in_progress',
                    'current_step' => 0,
                    'result' => 0,
                    'ip_address' => request()->ip(),
                ]
            );
        });

        $this->dispatch('close');

        $this->redirect(route('test.show', ['test' => $test->id], absolute: false), navigate: true);
    }
}; ?>
<div class="mt-auto space-y-2.5">
    @php($actionClass = 'flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border-2 border-b-4 px-3 py-2 text-center text-sm font-extrabold motion-safe:transition active:translate-y-0.5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2')

    @if($existingStatus === 'completed' && $existingTestId)
        <p class="flex items-center gap-1.5 text-sm font-bold text-emerald-800">
            <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none">check_circle</span>
            {{ __('Completed') }} ? {{ $existingResult }}%
        </p>
        <a href="{{ route('test.show', ['test' => $existingTestId]) }}" wire:navigate
            class="{{ $actionClass }} border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100">
            {{ __('View Result') }}
            <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none">arrow_forward</span>
        </a>
    @elseif($existingStatus === 'in_progress' && $existingTestId)
        @php($currentQuestion = min($existingStep + 1, max($questionsCount, 1)))
        <p class="flex items-center gap-1.5 text-sm font-bold text-sky-900">
            <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none">schedule</span>
            {{ __('Question :current of :total', ['current' => $currentQuestion, 'total' => max($questionsCount, 1)]) }}
        </p>
        <a href="{{ route('test.show', ['test' => $existingTestId]) }}" wire:navigate
            class="{{ $actionClass }} border-sky-800 bg-sky-700 text-white hover:bg-sky-800">
            {{ __('Continue Quiz') }}
            <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none">arrow_forward</span>
        </a>
    @else
        <button type="button" x-data x-on:click.prevent="$dispatch('open-modal', 'confirm-quiz-creation-{{ $quizId }}')"
            class="{{ $actionClass }} border-emerald-800 bg-emerald-700 text-white hover:bg-emerald-800">
            {{ __('Take Quiz') }}
            <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none">arrow_forward</span>
        </button>

        <x-modal name="confirm-quiz-creation-{{ $quizId }}" focusable>
            <div class="p-4 sm:p-6">
                <h2 class="font-display text-lg font-extrabold text-on-surface">
                    {{ __('Choose a quiz mode') }}
                </h2>

                <div class="mt-4 grid gap-3">
                    <a href="{{ route('quiz.practice', ['quiz' => $quizId]) }}" wire:navigate
                        class="block rounded-xl border-2 border-sky-200 bg-sky-50 p-3 text-left text-sky-950 hover:border-sky-400">
                        <span class="block font-extrabold">{{ __('Practice with explanations') }}</span>
                        <span class="mt-1 block text-sm">{{ __('See the answers as you go. Practice is unranked and can be repeated.') }}</span>
                    </a>

                    <button type="button" wire:click="start" wire:loading.attr="disabled" wire:target="start"
                        class="rounded-xl border-2 border-emerald-700 bg-emerald-700 p-3 text-left text-white hover:bg-emerald-800 disabled:opacity-70">
                        <span wire:loading.remove wire:target="start" class="block font-extrabold">{{ __('Start official test') }}</span>
                        <span wire:loading wire:target="start" class="block font-extrabold">{{ __('Starting...') }}</span>
                        <span class="mt-1 block text-sm">{{ __('One ranked attempt. Answers are revealed after you submit.') }}</span>
                    </button>
                </div>

                <div class="mt-4 flex justify-end">
                    <x-secondary-button type="button" x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                </div>
            </div>
        </x-modal>
    @endif

    @if($existingTestId)
        <a href="{{ route('quiz.practice', ['quiz' => $quizId]) }}" wire:navigate
            class="{{ $actionClass }} border-sky-200 bg-sky-50 text-sky-950 hover:bg-sky-100">
            {{ __('Practice with explanations') }}
        </a>
    @endif
</div>
