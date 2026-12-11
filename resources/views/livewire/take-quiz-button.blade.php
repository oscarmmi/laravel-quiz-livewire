<?php

use App\Models\Test;
use Livewire\Volt\Component;

new class extends Component {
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
        $existing = Test::query()
            ->where('user_id', auth()->id())
            ->where('quiz_id', $this->quizId)
            ->latest('id')
            ->first();

        if ($existing) {
            $this->dispatch('close');
            $this->redirect(route('test.show', ['test' => $existing->id], absolute: false), navigate: true);
            return;
        }

        $test = Test::create([
            'user_id' => auth()->id(),
            'quiz_id' => $this->quizId,
            'status' => 'in_progress',
            'current_step' => 0,
            'result' => 0,
            'ip_address' => request()->ip(),
        ]);

        $this->dispatch('close');

        $this->redirect(route('test.show', ['test' => $test->id], absolute: false), navigate: true);
    }
}; ?>
<div class="w-full flex items-center justify-between gap-2">
    @if($existingStatus === 'completed' && $existingTestId)
        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-primary-container/35 text-primary">
            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">check_circle</span>
            Completed · {{ $existingResult }}%
        </span>
        <a href="{{ route('test.show', ['test' => $existingTestId]) }}" wire:navigate
            class="inline-flex items-center text-sm font-semibold text-on-surface-variant hover:text-primary transition-colors">
            View Result
            <svg class="ml-1 w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
        </a>
    @elseif($existingStatus === 'in_progress' && $existingTestId)
        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-tertiary-container/45 text-on-tertiary-fixed">
            <span class="material-symbols-outlined text-sm">schedule</span>
            Q {{ min($existingStep + 1, max($questionsCount, 1)) }}/{{ max($questionsCount, 1) }}
        </span>
        <a href="{{ route('test.show', ['test' => $existingTestId]) }}" wire:navigate
            class="inline-flex items-center text-sm font-semibold text-secondary hover:text-secondary-dim transition-colors">
            Continue Quiz
            <svg class="ml-1 w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
        </a>
    @else
        <span></span>
        <button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-quiz-creation-{{ $quizId }}')" class="inline-flex items-center text-sm font-semibold text-indigo-600 hover:text-indigo-800 transition-colors">
            Take Quiz
            <svg class="ml-1 w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
        </button>

        <x-modal name="confirm-quiz-creation-{{ $quizId }}" focusable>
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900">
                    {{ __('Start Quiz') }}
                </h2>

                <p class="mt-1 text-sm text-gray-600">
                    {{ __('Are you sure you want to start this quiz now? You have one attempt, and your progress will be saved automatically so you can resume anytime.') }}
                </p>

                <div class="mt-6 flex justify-end">
                    <x-secondary-button type="button" x-on:click="$dispatch('close')">
                        {{ __('Cancel') }}
                    </x-secondary-button>

                    <x-primary-button type="button" wire:click="start" wire:loading.attr="disabled" wire:target="start" class="ms-3">
                        <span wire:loading.remove wire:target="start">{{ __('Take Quiz') }}</span>
                        <span wire:loading wire:target="start">{{ __('Starting...') }}</span>
                    </x-primary-button>
                </div>
            </div>
        </x-modal>
    @endif
</div>
