@extends(($adminPreview ?? false) ? 'admin.preview-layout' : 'layouts.app')

@section('title', 'Falola Psychiatry Practice | Mental Health Care')
@section('meta_description', 'Comprehensive and compassionate mental health care with a focus on empathy and respect, available in Alabama via telepsychiatry.')

@php
    $homepage = app(\App\Support\HomepageContent::class);
    $content ??= $homepage->approved();
    $services ??= $homepage->services();
    $insurers ??= config('practice.insurance_providers', []);
    $imageUrl ??= fn (array $image): string => asset($image['bundled_path']);
    $heroImages = $content['hero']['images'];
    $imagePositions = [
        'center' => 'object-center',
        'mountains' => 'object-[68%_center]',
        'left' => 'object-left',
        'right' => 'object-right',
        'top' => 'object-top',
        'bottom' => 'object-bottom',
    ];
    $hasOfficePhoto = $content['office']['image'] !== null;
@endphp

@section('content')
    @if ($content['insurance']['visible'])
        <section id="homepage-insurance" class="border-y border-brand-sand/70 bg-brand-beige">
            <div class="mx-auto grid max-w-7xl gap-8 px-5 py-10 sm:px-8 sm:py-11 lg:grid-cols-[0.75fr_1.75fr] lg:items-center lg:gap-12 lg:px-10 lg:py-10">
                <div class="lg:border-r lg:border-brand-green/30 lg:pr-12">
                    <h2 class="font-serif text-4xl font-normal leading-none tracking-[-0.025em] text-brand-green lg:text-[2.75rem]">
                        {{ $content['insurance']['heading'] }}
                    </h2>
                    <p class="mt-5 max-w-sm text-base leading-7 text-slate-700">
                        {{ $content['insurance']['description'] }}
                    </p>
                </div>

                <div>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
                        @foreach ($insurers as $insurer)
                            <x-site.insurance-logo :name="$insurer" />
                        @endforeach
                    </div>
                    <p class="mt-4 text-[0.8125rem] leading-5 text-slate-600">
                        {{ $content['insurance']['disclaimer'] }}
                    </p>
                </div>
            </div>
        </section>
    @endif

    <section
        class="relative isolate overflow-hidden bg-brand-ivory"
        x-data="heroCarousel({ count: {{ count($heroImages) }}, intervalMs: 5500 })"
        @mouseenter="pause()"
        @mouseleave="resume()"
        @focusin="pause()"
        @focusout="if (!$el.contains($event.relatedTarget)) { resume() }"
        aria-label="Homepage introduction"
        id="homepage-hero"
        data-home-hero
    >
        @foreach ($heroImages as $heroImage)
            <img
                class="absolute inset-0 -z-20 size-full object-cover transition-opacity duration-1000 ease-in-out motion-reduce:transition-none {{ $imagePositions[$heroImage['position']] }}"
                src="{{ $imageUrl($heroImage) }}"
                alt="{{ $heroImage['alt'] }}"
                width="2172"
                height="724"
                style="opacity: {{ $loop->first ? '1' : '0' }}"
                :style="`opacity: ${active === {{ $loop->index }} ? 1 : 0}`"
                :aria-hidden="(active !== {{ $loop->index }}).toString()"
                @if ($loop->first)
                    fetchpriority="high"
                @endif
                data-hero-slide
            >
        @endforeach
        <div class="absolute inset-0 -z-10 bg-[linear-gradient(90deg,rgba(251,248,242,1)_0%,rgba(251,248,242,0.96)_32%,rgba(251,248,242,0.68)_48%,rgba(251,248,242,0.08)_72%)] max-md:bg-[linear-gradient(90deg,rgba(251,248,242,0.98)_0%,rgba(251,248,242,0.9)_58%,rgba(251,248,242,0.42)_100%)]"></div>

        <div class="mx-auto flex min-h-[32rem] max-w-7xl items-center px-5 py-16 sm:px-8 lg:min-h-[28rem] lg:px-10 lg:py-14">
            <div class="max-w-xl">
                <h1 class="text-balance font-serif text-5xl font-normal leading-[0.95] tracking-[-0.035em] text-brand-green sm:text-6xl lg:text-[3.75rem] xl:text-[4rem]">
                    {{ $content['hero']['heading'] }}
                </h1>
                <p class="mt-4 max-w-lg text-base leading-6 text-slate-800 sm:text-lg sm:leading-7">
                    {{ $content['hero']['description'] }}
                </p>
                <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                    <x-site.button-link :href="route('appointments')" icon="calendar">
                        {{ $content['hero']['primary_label'] }}
                    </x-site.button-link>
                    @if ($content['hero']['secondary_visible'])
                        <x-site.button-link :href="route($content['hero']['secondary_route'])" variant="outline" arrow>
                            {{ $content['hero']['secondary_label'] }}
                        </x-site.button-link>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section id="homepage-introduction" class="bg-white">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-5 py-14 sm:px-8 lg:grid-cols-[0.95fr_1.45fr] lg:gap-14 lg:px-10 lg:py-10">
            <div class="overflow-hidden rounded-2xl bg-slate-100 shadow-[0_14px_36px_rgba(31,50,42,0.12)]">
                @if ($content['introduction']['image'])
                    <img
                        class="aspect-[3/2] w-full object-cover object-top"
                        src="{{ $imageUrl($content['introduction']['image']) }}"
                        alt="{{ $content['introduction']['image']['alt'] }}"
                        width="900"
                        height="650"
                        loading="lazy"
                    >
                @endif
            </div>

            <div>
                <h2 class="text-pretty font-serif text-4xl font-normal leading-tight tracking-[-0.025em] text-brand-green lg:text-[2.75rem]">
                    {{ $content['introduction']['heading'] }}
                </h2>
                <p class="mt-4 max-w-2xl text-[1.0625rem] leading-7 text-slate-700 lg:text-lg">
                    {{ $content['introduction']['description'] }}
                </p>
                <div class="mt-7">
                    <x-site.button-link :href="route($content['introduction']['button_route'])" arrow>
                        {{ $content['introduction']['button_label'] }}
                    </x-site.button-link>
                </div>
            </div>
        </div>
    </section>

    @if ($content['services']['visible'])
        <section id="homepage-services" class="bg-brand-ivory">
            <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 lg:px-10 lg:py-14">
                <div class="mx-auto max-w-3xl text-center">
                    <h2 class="font-serif text-4xl font-normal leading-tight tracking-[-0.025em] text-brand-green lg:text-[2.75rem]">
                        {{ $content['services']['heading'] }}
                    </h2>
                    <p class="mt-3 text-[1.0625rem] leading-7 text-slate-700 sm:text-lg">
                        {{ $content['services']['description'] }}
                    </p>
                </div>

                <div class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3 lg:gap-6">
                    @foreach ($services as $service)
                        <x-site.service-card
                            @class(['lg:col-start-2' => $loop->last])
                            :name="$service['name']"
                            :slug="$service['slug']"
                            :image="$service['image']"
                            :alt="$service['alt']"
                        />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($content['telepsychiatry']['visible'])
        <section id="homepage-telepsychiatry" class="bg-white px-5 py-16 sm:px-8 lg:px-10 lg:py-14">
            <div class="mx-auto grid max-w-7xl overflow-hidden rounded-3xl bg-brand-green shadow-[0_18px_45px_rgba(0,61,45,0.18)] lg:grid-cols-[1fr_1.2fr]">
                <div class="aspect-video lg:aspect-auto lg:min-h-[19rem]">
                    @if ($content['telepsychiatry']['image'])
                        <img
                            class="size-full object-cover"
                            src="{{ $imageUrl($content['telepsychiatry']['image']) }}"
                            alt="{{ $content['telepsychiatry']['image']['alt'] }}"
                            width="1200"
                            height="720"
                            loading="lazy"
                        >
                    @endif
                </div>

                <div class="relative flex items-center overflow-hidden px-7 py-10 text-white sm:px-10 lg:px-14 lg:py-12">
                    <div class="relative">
                        <h2 class="max-w-xl font-serif text-4xl font-normal leading-tight tracking-[-0.02em] lg:text-[2.75rem]">
                            {{ $content['telepsychiatry']['heading'] }}
                        </h2>
                        <p class="mt-4 max-w-xl text-base leading-7 text-white/85 sm:text-lg">
                            {{ $content['telepsychiatry']['description'] }}
                        </p>
                        <div class="mt-7">
                            <x-site.button-link :href="route($content['telepsychiatry']['button_route'])" variant="light" arrow>
                                {{ $content['telepsychiatry']['button_label'] }}
                            </x-site.button-link>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($content['testimonials']['visible'])
        <section id="homepage-testimonials" class="relative isolate overflow-hidden bg-white" aria-labelledby="testimonials-heading">
            <div class="absolute inset-x-0 top-0 -z-10 h-48 bg-gradient-to-b from-brand-beige/55 to-transparent"></div>

            <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 lg:px-10 lg:py-20">
                <div class="mx-auto max-w-3xl text-center">
                    <h2 id="testimonials-heading" class="font-serif text-4xl font-normal leading-tight tracking-[-0.025em] text-brand-green lg:text-[2.75rem]">
                        {{ $content['testimonials']['heading'] }}
                    </h2>
                </div>

                <div
                    class="mx-auto mt-9 max-w-6xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-green"
                    x-data="{
                        active: 0,
                        count: {{ count($testimonials) }},
                        intervalId: null,
                        autoplayPaused: {{ $content['testimonials']['autoplay'] ? 'false' : 'true' }},
                        interactionPaused: false,
                        prefersReducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                        init() {
                            if (this.prefersReducedMotion) {
                                this.autoplayPaused = true;
                            } else {
                                this.startAutoplay();
                            }
                        },
                        startAutoplay() {
                            this.stopAutoplay();

                            if (this.autoplayPaused || this.interactionPaused || this.count < 2) {
                                return;
                            }

                            this.intervalId = window.setInterval(() => {
                                this.active = (this.active + 1) % this.count;
                            }, {{ (int) $content['testimonials']['interval'] }});
                        },
                        stopAutoplay() {
                            if (this.intervalId !== null) {
                                window.clearInterval(this.intervalId);
                                this.intervalId = null;
                            }
                        },
                        restartAutoplay() {
                            if (!this.autoplayPaused && !this.interactionPaused) {
                                this.startAutoplay();
                            }
                        },
                        goTo(index) {
                            this.active = index;
                            this.restartAutoplay();
                        },
                        next() {
                            this.active = (this.active + 1) % this.count;
                            this.restartAutoplay();
                        },
                        previous() {
                            this.active = (this.active - 1 + this.count) % this.count;
                            this.restartAutoplay();
                        },
                        pauseForInteraction() {
                            this.interactionPaused = true;
                            this.stopAutoplay();
                        },
                        resumeAfterInteraction() {
                            this.interactionPaused = false;
                            this.restartAutoplay();
                        },
                        toggleAutoplay() {
                            this.autoplayPaused = !this.autoplayPaused;

                            if (this.autoplayPaused) {
                                this.stopAutoplay();
                            } else {
                                this.startAutoplay();
                            }
                        },
                        destroy() {
                            this.stopAutoplay();
                        },
                    }"
                    @mouseenter="pauseForInteraction()"
                    @mouseleave="resumeAfterInteraction()"
                    @focusin="pauseForInteraction()"
                    @focusout="if (!$el.contains($event.relatedTarget)) { resumeAfterInteraction() }"
                    @keydown.left.prevent.stop="previous()"
                    @keydown.right.prevent.stop="next()"
                    @keydown.home.prevent.stop="goTo(0)"
                    @keydown.end.prevent.stop="goTo(count - 1)"
                    role="region"
                    aria-roledescription="carousel"
                    aria-label="Patient testimonials"
                    tabindex="0"
                >
                    <div class="grid grid-cols-2 items-center gap-4 md:grid-cols-[3.5rem_minmax(0,1fr)_3.5rem] md:gap-5 lg:gap-7">
                        <button
                            type="button"
                            class="order-2 inline-flex size-12 justify-self-end rounded-full border border-brand-green/25 bg-white text-brand-green shadow-[0_5px_15px_rgba(0,61,45,0.12)] motion-safe:transition motion-safe:duration-200 hover:border-brand-green hover:bg-brand-green hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-green md:order-1 md:col-start-1 md:row-start-1 md:justify-self-center"
                            @click="previous()"
                            aria-label="Show previous testimonial"
                            aria-controls="testimonial-slides"
                            data-testimonial-previous
                        >
                            <svg class="m-auto size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.5 17-5-5 5-5" />
                            </svg>
                        </button>

                        <div
                            id="testimonial-slides"
                            class="relative order-1 col-span-2 grid overflow-hidden rounded-[2rem] border border-brand-sand bg-white/75 px-6 py-9 shadow-[0_22px_60px_rgba(0,61,45,0.1)] sm:px-10 sm:py-11 md:order-2 md:col-span-1 md:col-start-2 md:row-start-1 lg:px-16 lg:py-12"
                            :aria-live="autoplayPaused || interactionPaused ? 'polite' : 'off'"
                            aria-atomic="true"
                        >
                            <svg class="absolute -left-2 -top-5 size-32 text-brand-green/8 sm:left-4 sm:size-36" viewBox="0 0 64 64" fill="currentColor" aria-hidden="true">
                                <path d="M13.8 35.1c0-11.7 6.2-21.1 18.5-28.2l3.2 5.2C27.8 17.4 24 23.2 23.8 29.6h10.6v23H13.8V35.1Zm27.3 0c0-11.7 6.2-21.1 18.5-28.2l3.2 5.2c-7.7 5.3-11.5 11.1-11.7 17.5h10.6v23H41.1V35.1Z" />
                            </svg>

                            @foreach ($testimonials as $testimonial)
                                <article
                                    x-show="active === {{ $loop->index }}"
                                    x-transition:enter="motion-safe:transition-opacity motion-safe:duration-500 motion-safe:ease-out"
                                    x-transition:enter-start="opacity-0"
                                    x-transition:enter-end="opacity-100"
                                    @if (! $loop->first) x-cloak @endif
                                    class="relative col-start-1 row-start-1"
                                    role="group"
                                    aria-roledescription="slide"
                                    aria-label="{{ $loop->iteration }} of {{ $loop->count }}"
                                    data-testimonial-slide
                                >
                                    <blockquote class="mx-auto max-w-4xl">
                                        <p class="text-pretty text-[1.0625rem] leading-8 text-slate-800 sm:text-xl sm:leading-9 lg:text-[1.375rem]">
                                            {{ $testimonial['quote'] }}
                                        </p>
                                        <footer class="mt-7 flex flex-wrap items-baseline gap-x-3 gap-y-1 border-t border-brand-sand/80 pt-5">
                                            <cite class="not-italic font-semibold text-brand-green">{{ $testimonial['name'] }}</cite>
                                            <span class="text-sm text-slate-600">{{ $testimonial['date'] }}</span>
                                        </footer>
                                    </blockquote>
                                </article>
                            @endforeach
                        </div>

                        <button
                            type="button"
                            class="order-3 inline-flex size-12 justify-self-start rounded-full border border-brand-green bg-brand-green text-white shadow-[0_5px_15px_rgba(0,61,45,0.2)] motion-safe:transition motion-safe:duration-200 hover:border-brand-green-dark hover:bg-brand-green-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-green md:col-start-3 md:row-start-1 md:justify-self-center"
                            @click="next()"
                            aria-label="Show next testimonial"
                            aria-controls="testimonial-slides"
                            data-testimonial-next
                        >
                            <svg class="m-auto size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9.5 7 5 5-5 5" />
                            </svg>
                        </button>
                    </div>

                    <div class="mt-6 flex flex-col items-center gap-4">
                        <div class="flex flex-wrap items-center justify-center gap-1" aria-label="Choose a testimonial">
                            @foreach ($testimonials as $testimonial)
                                <button
                                    type="button"
                                    class="group inline-flex size-6 items-center justify-center rounded-full focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-green"
                                    @click="goTo({{ $loop->index }})"
                                    :aria-current="active === {{ $loop->index }} ? 'true' : 'false'"
                                    aria-label="Show testimonial {{ $loop->iteration }} of {{ $loop->count }} from {{ $testimonial['name'] }}"
                                    aria-controls="testimonial-slides"
                                    data-testimonial-indicator
                                >
                                    <span
                                        class="size-2 rounded-full motion-safe:transition-all motion-safe:duration-300"
                                        :class="active === {{ $loop->index }} ? 'bg-brand-green ring-2 ring-brand-green/20 ring-offset-2' : 'bg-brand-green/30 group-hover:bg-brand-green/55'"
                                        aria-hidden="true"
                                    ></span>
                                </button>
                            @endforeach
                        </div>

                        <button
                            type="button"
                            class="inline-flex size-10 items-center justify-center rounded-full text-slate-700 motion-safe:transition hover:bg-brand-beige hover:text-brand-green focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-green"
                            @click="toggleAutoplay()"
                            :aria-label="autoplayPaused ? 'Play automatic testimonial rotation' : 'Pause automatic testimonial rotation'"
                            aria-controls="testimonial-slides"
                            data-testimonial-autoplay
                        >
                            <span class="inline-flex size-6 items-center justify-center rounded-full border border-brand-green text-brand-green" aria-hidden="true">
                                <svg x-show="!autoplayPaused" class="size-3" viewBox="0 0 16 16" fill="currentColor">
                                    <path d="M4 3.5h2.25v9H4v-9Zm5.75 0H12v9H9.75v-9Z" />
                                </svg>
                                <svg x-show="autoplayPaused" x-cloak class="ml-0.5 size-3" viewBox="0 0 16 16" fill="currentColor">
                                    <path d="M4.5 2.8v10.4L13 8 4.5 2.8Z" />
                                </svg>
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($content['office']['visible'])
        <section id="homepage-office" class="border-y border-brand-sand/70 bg-brand-beige" data-home-office-location>
            <div @class([
                'mx-auto px-5 py-14 sm:px-8 lg:px-10 lg:py-16',
                'max-w-7xl' => $hasOfficePhoto,
                'max-w-5xl' => ! $hasOfficePhoto,
            ])>
                <h2 class="text-center font-serif text-4xl font-normal leading-tight tracking-[-0.025em] text-brand-green lg:text-[2.75rem]">
                    {{ $content['office']['heading'] }}
                </h2>
                @if (filled($content['office']['description']))
                    <p class="mx-auto mt-4 max-w-2xl text-center text-lg leading-7 text-slate-700">{{ $content['office']['description'] }}</p>
                @endif

                <div @class([
                    'mt-9 grid items-stretch gap-5 lg:gap-6',
                    'lg:grid-cols-3' => $hasOfficePhoto,
                    'lg:grid-cols-[0.8fr_1.5fr]' => ! $hasOfficePhoto,
                ])>
                    <div class="flex flex-col justify-center rounded-3xl border border-brand-sand bg-white/70 p-7 shadow-[0_14px_36px_rgba(31,50,42,0.08)] lg:p-8">
                        <address class="text-lg font-semibold not-italic leading-7 text-slate-800">
                            {{ config('practice.address.line_1') }}<br>
                            {{ config('practice.address.city_state_zip') }}
                        </address>
                        <div class="mt-7">
                            <x-site.button-link class="w-full" :href="config('practice.address.directions_url')" variant="outline" arrow external>
                                {{ $content['office']['button_label'] }}
                            </x-site.button-link>
                        </div>
                    </div>

                    @if ($hasOfficePhoto)
                        <figure class="aspect-[16/11] overflow-hidden rounded-3xl border border-brand-sand bg-white shadow-[0_14px_36px_rgba(31,50,42,0.1)]" data-office-building-photo>
                            <img
                                class="size-full object-cover object-center"
                                src="{{ $imageUrl($content['office']['image']) }}"
                                alt="{{ $content['office']['image']['alt'] }}"
                                width="1774"
                                height="887"
                                loading="lazy"
                            >
                        </figure>
                    @endif

                    @if (! ($adminPreview ?? false))
                        <div @class([
                            'overflow-hidden rounded-3xl border border-brand-sand bg-white shadow-[0_14px_36px_rgba(31,50,42,0.1)]',
                            'aspect-[16/11]' => $hasOfficePhoto,
                            'aspect-video' => ! $hasOfficePhoto,
                        ])>
                            <iframe
                                class="size-full"
                                src="{{ config('practice.address.map_embed_url') }}"
                                title="Google Map showing Falola Psychiatry Practice"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                            ></iframe>
                        </div>
                    @else
                        @if ($homepageEditorPreview ?? false)
                            <div class="grid min-h-44 place-items-center rounded-3xl border border-brand-sand bg-white/70 px-5 text-center text-sm text-brand-green">
                                The map appears on the public homepage.
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </section>
    @endif
    @if ($content['appointment']['visible'])
        <x-site.home-appointment :content="$content['appointment']" :background="$content['appointment']['image'] ? $imageUrl($content['appointment']['image']) : ''" />
    @endif
@endsection
