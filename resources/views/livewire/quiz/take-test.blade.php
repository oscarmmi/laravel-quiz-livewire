<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                @if($isSubmitted)
                    <div class="text-center py-8">
                        <div class="mb-4 inline-flex items-center justify-center w-16 h-16 rounded-full bg-green-100 text-green-500">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        </div>
                        <h2 class="text-2xl font-bold mb-2">Quiz Completed!</h2>
                        <p class="text-gray-600 mb-6">You have successfully finished the quiz.</p>
                        
                        <div class="bg-gray-50 rounded-lg p-6 max-w-md mx-auto mb-8 border border-gray-200">
                            <p class="text-lg font-medium text-gray-800">Your Score</p>
                            <p class="text-4xl font-bold text-indigo-600 mt-2">{{ $score }} %</p>
                        </div>

                        <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Back to Dashboard
                        </a>
                    </div>
                @else
                    <h2 class="text-2xl font-bold mb-4">{{ $quiz->title }}</h2>
                    <p class="mb-6">{{ $quiz->description }}</p>

                    <div x-data="{ step: 0, total: {{ $quiz->questions->count() }} }">
                        <!-- Progress Bar -->
                        <div class="mb-2 bg-gray-200 rounded-full h-2.5">
                            <div class="bg-indigo-600 h-2.5 rounded-full transition-all duration-300" x-bind:style="'width: ' + ((step + 1) / total * 100) + '%'"></div>
                        </div>
                        <div class="mb-6 text-sm text-gray-500 text-right">
                            Question <span x-text="step + 1"></span> of <span x-text="total"></span>
                        </div>

                        <div class="space-y-8 min-h-[250px]">
                            @foreach($quiz->questions as $index => $question)
                                <div class="border-t pt-6" x-show="step === {{ $index }}" x-cloak>
                                    @if($question->version || $question->categories->isNotEmpty())
                                        <div class="flex flex-wrap items-center gap-2 mb-3">
                                            @foreach($question->categories as $category)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                    {{ $category->name }}
                                                </span>
                                            @endforeach
                                            @if($question->version)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                                    </svg>
                                                    {{ $question->version }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif

                                    @php
                                        $indexedOptions = $question->options
                                            ->sortBy(fn ($opt) => crc32($test->id . '-' . $question->id . '-' . $opt->id))
                                            ->values();
                                        $correctOptions = $indexedOptions
                                            ->map(fn ($opt, $idx) => [
                                                'letter' => chr(65 + $idx),
                                                'text' => $opt->text,
                                                'correct' => (bool) $opt->correct,
                                            ])
                                            ->filter(fn ($item) => $item['correct'])
                                            ->values();
                                    @endphp

                                    <h3 class="text-lg font-semibold mb-3">{{ $question->question_text }}</h3>

                                    @if($question->code_snippet)
                                        <div class="mb-4 rounded-lg overflow-hidden">
                                            <pre class="!p-4 overflow-x-auto text-sm"><code>{{ $question->code_snippet }}</code></pre>
                                        </div>
                                    @endif

                                    @if($question->answer_explanation || $correctOptions->isNotEmpty())
                                        <div class="mb-6 border border-indigo-200 rounded-lg overflow-hidden" x-data="{ open: false }">
                                            <button type="button" x-on:click="open = !open"
                                                class="w-full flex items-center justify-between p-4 bg-indigo-50 hover:bg-indigo-100 transition-colors text-indigo-800 text-sm uppercase tracking-wide font-bold">
                                                <span class="flex items-center">
                                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                    Explanation
                                                </span>
                                                <svg class="w-4 h-4 transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''"
                                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                                </svg>
                                            </button>
                                            <div x-show="open"
                                                x-transition:enter="transition ease-out duration-200"
                                                x-transition:enter-start="opacity-0"
                                                x-transition:enter-end="opacity-100"
                                                x-transition:leave="transition ease-in duration-150"
                                                x-transition:leave-start="opacity-100"
                                                x-transition:leave-end="opacity-0"
                                                class="p-4 text-indigo-900 text-sm border-t border-indigo-200 space-y-3 bg-white">
                                                @if($question->answer_explanation)
                                                    <p class="leading-relaxed">{{ $question->answer_explanation }}</p>
                                                @endif

                                                @if($correctOptions->isNotEmpty())
                                                    <div class="rounded-md bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-emerald-900">
                                                        <p class="text-xs font-bold uppercase tracking-wide text-emerald-700 mb-1">
                                                            {{ $correctOptions->count() > 1 ? 'Correct Answers' : 'Correct Answer' }}
                                                        </p>
                                                        <ul class="space-y-1">
                                                            @foreach($correctOptions as $correct)
                                                                <li class="text-sm font-medium">
                                                                    <span class="font-bold">{{ $correct['letter'] }}.</span> {{ $correct['text'] }}
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                @endif

                                                @if($question->more_info_link)
                                                    <div class="pt-1">
                                                        <a href="{{ $question->more_info_link }}" target="_blank" rel="noopener noreferrer"
                                                            class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-800 hover:underline">
                                                            Official documentation
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                                            </svg>
                                                        </a>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    @if($question->type === \App\Enums\QuestionType::SingleLine)
                                        <x-text-input wire:model="answers.{{ $question->id }}" type="text" class="w-full mt-2" placeholder="Type your answer here..." />
                                    @elseif($question->type === \App\Enums\QuestionType::MultiLine)
                                        <textarea wire:model="answers.{{ $question->id }}" class="mt-2 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" rows="4" placeholder="Type your detailed answer here..."></textarea>
                                    @elseif($question->type === \App\Enums\QuestionType::UniqueAnswer)
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                                            @foreach($indexedOptions as $optIndex => $option)
                                                @php $letter = chr(65 + $optIndex); @endphp
                                                <label class="flex items-start p-4 border rounded-lg hover:bg-gray-50 cursor-pointer transition-colors">
                                                    <input type="radio" wire:model="answers.{{ $question->id }}" name="question_{{ $question->id }}" value="{{ $option->id }}" class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                                                    <span class="ml-3">
                                                        <span class="font-bold text-indigo-700 mr-1">{{ $letter }}.</span>
                                                        {{ $option->text }}
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @elseif($question->type === \App\Enums\QuestionType::MultiAnswer)
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                                            @foreach($indexedOptions as $optIndex => $option)
                                                @php $letter = chr(65 + $optIndex); @endphp
                                                <label class="flex items-start p-4 border rounded-lg hover:bg-gray-50 cursor-pointer transition-colors">
                                                    <input type="checkbox" wire:model="answers.{{ $question->id }}.{{ $option->id }}" value="{{ $option->id }}" class="mt-0.5 text-indigo-600 focus:ring-indigo-500 rounded border-gray-300">
                                                    <span class="ml-3">
                                                        <span class="font-bold text-indigo-700 mr-1">{{ $letter }}.</span>
                                                        {{ $option->text }}
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-8 flex justify-between gap-3 border-t pt-6">
                            <div class="flex gap-3">
                                <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150">
                                    Cancel
                                </a>
                                <button type="button" x-show="step > 0" x-on:click="step--" x-cloak class="inline-flex items-center px-4 py-2 bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-300 focus:bg-gray-300 active:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                    Back
                                </button>
                            </div>
                            
                            <div class="flex gap-3">
                                <x-primary-button type="button" x-show="step < (total - 1)" x-on:click.prevent="step++">
                                    Next
                                </x-primary-button>
<div x-show="step >= (total - 1)">
                                        <x-primary-button x-on:click="$dispatch('open-modal', 'confirm-submit')">
                                            Submit Quiz
                                        </x-primary-button>
                                    </div>

                                    <x-modal name="confirm-submit" :show="false">
                                        <div class="p-6">
                                            <h3 class="text-lg font-medium text-gray-900">
                                                Submit Quiz?
                                            </h3>
                                            <p class="mt-2 text-sm text-gray-600">
                                                Are you sure you want to submit your quiz? Once submitted, you cannot change your answers.
                                            </p>
                                            <div class="mt-6 flex justify-end gap-3">
                                                <x-secondary-button x-on:click="$dispatch('close-modal', 'confirm-submit')">
                                                    Cancel
                                                </x-secondary-button>
                                                <x-primary-button wire:click="submit" x-on:click="$dispatch('close-modal', 'confirm-submit')">
                                                    Confirm Submit
                                                </x-primary-button>
                                            </div>
                                        </div>
                                    </x-modal>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
