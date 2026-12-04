@extends(($adminPreview ?? false) ? 'admin.preview-layout' : 'layouts.app')

@section('title', 'About Dr. Michael Falola | Falola Psychiatry Practice')
@section('meta_description', 'Learn about Dr. Michael Falola\'s documented psychiatry training, clinical appointments, academic work, research interests, and publications.')

@section('content')
    <section id="about-introduction" class="overflow-hidden bg-brand-ivory">
        <div class="mx-auto grid max-w-[90rem] lg:h-[27rem] lg:grid-cols-[1.08fr_0.92fr]">
            <div class="flex items-center px-5 py-14 sm:px-8 lg:px-14 lg:py-10 xl:px-20">
                <div class="max-w-xl">
                    <h1 class="font-serif text-5xl font-normal leading-[0.98] tracking-[-0.035em] text-brand-green lg:text-[3.5rem]">
                        {{ $content['introduction']['heading'] }}
                    </h1>
                    <p class="mt-4 max-w-lg text-[1.0625rem] leading-7 text-slate-800">
                        {{ $content['introduction']['description'] }}
                    </p>
                    <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                        <x-site.button-link :href="route('appointments')" icon="calendar">
                            {{ $content['introduction']['primary_label'] }}
                        </x-site.button-link>
                        <x-site.button-link :href="route($content['introduction']['secondary_route'])" variant="outline" arrow>
                            {{ $content['introduction']['secondary_label'] }}
                        </x-site.button-link>
                    </div>
                </div>
            </div>

            <div class="h-80 overflow-hidden lg:h-full">
                @if ($content['introduction']['image'])
                    <img
                        class="h-full w-full object-cover object-[50%_39%]"
                        src="{{ $imageUrl($content['introduction']['image']) }}"
                        style="object-position: {{ (int) $content['introduction']['position_x'] }}% {{ (int) $content['introduction']['position_y'] }}%"
                        alt="{{ $content['introduction']['image']['alt'] }}"
                        width="860"
                        height="1128"
                        fetchpriority="high"
                    >
                @endif
            </div>
        </div>
    </section>

    <section id="about-biography" class="bg-white">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-5 py-12 sm:px-8 lg:grid-cols-[0.82fr_1.18fr] lg:gap-14 lg:px-10">
            <div class="mx-auto w-full max-w-sm overflow-hidden rounded-xl bg-slate-100 shadow-[0_10px_28px_rgba(31,50,42,0.1)]">
                @if ($content['biography']['image'])
                    <img
                        class="h-auto w-full"
                        src="{{ $imageUrl($content['biography']['image']) }}"
                        alt="{{ $content['biography']['image']['alt'] }}"
                        width="978"
                        height="1170"
                        loading="lazy"
                    >
                @endif
            </div>

            <div>
                <h2 class="font-serif text-4xl font-normal leading-tight tracking-[-0.025em] text-brand-green sm:text-[2.75rem]">
                    {{ $content['biography']['heading'] }}
                </h2>
                <div class="mt-5 space-y-4 text-base leading-7 text-slate-700 sm:text-[1.0625rem] sm:leading-8">
                    @foreach ($content['biography']['paragraphs'] as $paragraph)
                        <p>
                            @switch($paragraph['style'])
                                @case('emphasis') <em>{{ $paragraph['text'] }}</em> @break
                                @case('strong') <strong>{{ $paragraph['text'] }}</strong> @break
                                @default {{ $paragraph['text'] }}
                            @endswitch
                        </p>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section id="about-education" class="border-y border-brand-sand/70 bg-brand-beige">
        <div class="mx-auto grid max-w-6xl gap-12 px-5 py-12 sm:px-8 lg:grid-cols-[0.95fr_1.05fr] lg:gap-14 lg:px-10">
            <div class="lg:border-r lg:border-brand-green/20 lg:pr-14">
                <h2 class="font-serif text-4xl font-normal tracking-[-0.025em] text-brand-green">
                    {{ $content['education']['heading'] }}
                </h2>
                @foreach ($content['education']['entries'] as $entry)
                    <div class="mt-7 flex items-start gap-5">
                        <span class="grid size-14 shrink-0 place-items-center rounded-xl bg-white/65 text-brand-green" aria-hidden="true">
                            <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m3 9 9-4 9 4-9 4-9-4Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 11v4.25c2.9 2.3 7.6 2.3 10.5 0V11M21 9v5" />
                            </svg>
                        </span>
                        <div>
                            <h3 class="font-serif text-2xl font-normal text-brand-green">{{ $entry['title'] }}</h3>
                            <p class="mt-1 text-base leading-7 text-slate-800">{{ $entry['institution'] }}</p>
                            <p class="text-sm leading-6 text-slate-600">{{ $entry['dates'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="space-y-8">
                <div id="about-clinical">
                    <h2 class="font-serif text-3xl font-normal tracking-[-0.025em] text-brand-green">
                        {{ $content['clinical']['heading'] }}
                    </h2>
                    <p class="mt-3 text-base leading-7 text-slate-700">
                        {{ $content['clinical']['description'] }}
                    </p>
                </div>

                <div id="about-research">
                    <h2 class="font-serif text-3xl font-normal tracking-[-0.025em] text-brand-green">
                        {{ $content['research']['heading'] }}
                    </h2>
                    <p class="mt-3 text-base leading-7 text-slate-700">
                        {{ $content['research']['description'] }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-white">
        <div class="mx-auto grid max-w-6xl gap-12 px-5 py-12 sm:px-8 lg:grid-cols-[0.9fr_1.1fr] lg:gap-14 lg:px-10">
            <div id="about-publications" class="lg:border-r lg:border-brand-green/20 lg:pr-14">
                <h2 class="font-serif text-4xl font-normal tracking-[-0.025em] text-brand-green">
                    {{ $content['publications']['heading'] }}
                </h2>
                <p class="mt-4 text-base leading-7 text-slate-700">
                    {{ $content['publications']['description'] }}
                </p>
                @if ($content['publications']['links'] !== [])
                    <div class="mt-6 flex flex-wrap items-center gap-5">
                        @foreach ($content['publications']['links'] as $link)
                            @if (filled($link['url']) && filled($link['label']))
                                @if ($link['style'] === 'outline')
                                    <x-site.button-link :href="$link['url']" variant="outline" arrow external>
                                        {{ $link['label'] }}
                                    </x-site.button-link>
                                @else
                                    <a
                                        class="text-sm font-semibold text-brand-green underline decoration-brand-green/35 underline-offset-4 transition hover:text-brand-green-dark"
                                        href="{{ $link['url'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        {{ $link['label'] }}
                                    </a>
                                @endif
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <div id="about-recognition">
                <h2 class="font-serif text-4xl font-normal leading-tight tracking-[-0.025em] text-brand-green">
                    {{ $content['recognition']['heading'] }}
                </h2>
                @foreach ($content['recognition']['paragraphs'] as $paragraph)
                    <p class="mt-4 text-base leading-7 text-slate-700">
                        {{ $paragraph['text'] }}
                    </p>
                @endforeach

                @if ($content['recognition']['accordion_visible'])
                    <details class="group mt-6 rounded-xl border border-brand-sand bg-brand-ivory" @if ($adminPreview ?? false) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 font-semibold text-brand-green focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-green">
                            <span>{{ $content['recognition']['accordion_title'] }}</span>
                            <svg class="size-4 shrink-0 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                            </svg>
                        </summary>
                        <div class="grid gap-x-8 border-t border-brand-sand px-5 py-4 md:grid-cols-2">
                            @foreach ($content['recognition']['appointments'] as $appointment)
                                <div class="border-b border-brand-sand/70 py-3 last:border-b-0 md:[&:nth-last-child(-n+2)]:border-b-0">
                                    <h3 class="font-serif text-lg font-normal leading-snug text-brand-green">{{ $appointment['role'] }}</h3>
                                    <p class="mt-1 text-sm leading-5 text-slate-700">{{ $appointment['organization'] }}</p>
                                    <p class="mt-1 text-xs font-semibold uppercase tracking-[0.1em] text-brand-navy">{{ $appointment['dates'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif
            </div>
        </div>
    </section>

    @if ($content['appointment']['visible'])
        <section id="about-appointment" class="relative isolate overflow-hidden">
            @if ($content['appointment']['image'])
                <img
                    class="absolute inset-0 -z-20 size-full object-cover object-center"
                    src="{{ $imageUrl($content['appointment']['image']) }}"
                    style="object-position: {{ (int) $content['appointment']['position_x'] }}% {{ (int) $content['appointment']['position_y'] }}%"
                    alt=""
                    width="2172"
                    height="724"
                    loading="lazy"
                >
            @endif
            <div class="absolute inset-0 -z-10 bg-brand-ivory/70 backdrop-blur-[1px]"></div>

            <div class="mx-auto flex max-w-7xl items-center justify-center px-5 py-14 text-center sm:px-8 lg:px-10">
                <div class="max-w-2xl">
                    <h2 class="font-serif text-5xl font-normal tracking-[-0.03em] text-brand-green">
                        {{ $content['appointment']['heading'] }}
                    </h2>
                    <p class="mx-auto mt-3 max-w-xl text-base leading-7 text-slate-800">
                        {{ $content['appointment']['description'] }}
                    </p>
                    <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                        <x-site.button-link :href="route('appointments')" icon="calendar">
                            {{ $content['appointment']['primary_label'] }}
                        </x-site.button-link>
                        <x-site.button-link :href="route('contact')" variant="outline" icon="phone">
                            {{ $content['appointment']['secondary_label'] }}
                        </x-site.button-link>
                    </div>
                </div>
            </div>
        </section>
    @endif
@endsection
