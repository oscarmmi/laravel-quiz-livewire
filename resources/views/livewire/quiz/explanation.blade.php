@php
    $correctOptions = $options->where('correct', true);
    $hasVideo = $question->hasVideo();
    $videoEmbedUrl = $question->videoEmbedUrl();
@endphp

@if($question->answer_explanation || $correctOptions->isNotEmpty() || $question->more_info_link || $hasVideo)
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

            @if($hasVideo)
                <div x-data="{ showVideo: false }" class="space-y-3">
                    <button
                        type="button"
                        x-on:click="showVideo = !showVideo"
                        :aria-expanded="showVideo.toString()"
                        class="inline-flex min-h-11 items-center gap-2 rounded-full border-2 border-primary/30 bg-primary-container/25 px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-primary transition-all hover:bg-primary-container/40"
                    >
                        <span aria-hidden="true" class="material-symbols-outlined text-lg leading-none" x-text="showVideo ? 'expand_less' : 'play_circle'">play_circle</span>
                        <span x-text="showVideo ? @js(__('Hide video explanation')) : @js(__('Watch video explanation'))">{{ __('Watch video explanation') }}</span>
                    </button>

                    <template x-if="showVideo">
                        <div class="mx-auto aspect-[9/16] w-full max-w-[320px] overflow-hidden rounded-xl border-2 border-outline-variant/25 bg-black shadow-md">
                            @if($videoEmbedUrl)
                                <iframe
                                    src="{{ $videoEmbedUrl }}"
                                    title="{{ __('Video explanation') }}"
                                    class="h-full w-full"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen
                                    loading="lazy"
                                ></iframe>
                            @else
                                <video
                                    controls
                                    playsinline
                                    preload="metadata"
                                    class="h-full w-full object-contain"
                                >
                                    <source src="{{ $question->video_url }}" />
                                </video>
                            @endif
                        </div>
                    </template>
                </div>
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
