@php
    $correctOptions = $options->where('correct', true);
@endphp

@if($question->answer_explanation || $correctOptions->isNotEmpty() || $question->more_info_link)
    <details class="mb-4 overflow-hidden rounded-lg border border-secondary/25 bg-surface-container-lowest">
        <summary class="min-h-11 cursor-pointer break-words bg-secondary-container/25 px-4 py-3 text-sm font-extrabold text-secondary">
            {{ $heading }}
        </summary>

        <div class="space-y-4 border-t border-secondary/20 p-3.5 text-sm text-on-surface sm:p-4">
            @if($correctOptions->isNotEmpty())
                <div class="border-s-4 border-emerald-600 bg-emerald-50 px-3 py-2.5">
                    <p class="mb-1 text-xs font-extrabold text-emerald-900">{{ trans_choice('Correct answer|Correct answers', $correctOptions->count()) }}</p>
                    <ul class="space-y-1 leading-relaxed text-emerald-950">
                        @foreach($correctOptions as $index => $option)
                            <li class="flex items-baseline gap-2">
                                <span class="shrink-0 font-extrabold text-emerald-800">{{ chr(65 + $index) }}.</span>
                                <span class="min-w-0 break-words">{{ $option->text }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($question->answer_explanation)
                <p class="whitespace-pre-line break-words leading-relaxed text-on-surface-variant">{{ $question->answer_explanation }}</p>
            @endif

            @if($question->more_info_link)
                <a href="{{ $question->more_info_link }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 py-2 font-bold text-secondary hover:underline">
                    {{ __('Official documentation') }}
                    <span aria-hidden="true" class="material-symbols-outlined text-sm">open_in_new</span>
                </a>
            @endif
        </div>
    </details>
@endif
