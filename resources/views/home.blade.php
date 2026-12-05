@extends(($adminPreview ?? false) ? 'admin.preview-layout' : 'layouts.app')

@section('title', 'Falola Psychiatry Practice | Mental Health Care')
@section('meta_description', 'Comprehensive and compassionate mental health care with a focus on empathy and respect, available in Alabama via telepsychiatry.')

@php
    $homepage = app(\App\Support\HomepageContent::class);
    $content ??= $homepage->approved();
    $services ??= $homepage->services();
    $insurers ??= app(\App\Support\InsuranceCollection::class)->published();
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
    $contactDetails ??= request()->attributes->get('publishedContactDetails');
    $officeAddress = $contactDetails === null ? config('practice.address') : $contactDetails['address'];
    $officeMap = $contactDetails === null ? config('practice.address.map_embed_url') : $contactDetails['map_url'];
    $officeDirections = isset($contactDetails) ? $contactDetails['directions_url'] : config('practice.address.directions_url');
@endphp

@section('content')
    @include('components.site.insurance-section', ['section' => $content['insurance'], 'providers' => $insurers])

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
                            :image-url="$service['imageUrl'] ?? null"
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

    @include('components.site.testimonial-carousel', ['section' => $content['testimonials']])

    @if ($content['office']['visible'] && $officeAddress)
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
                    'lg:grid-cols-3' => $hasOfficePhoto && $officeMap,
                    'lg:grid-cols-2' => $hasOfficePhoto && ! $officeMap,
                    'lg:grid-cols-[0.8fr_1.5fr]' => ! $hasOfficePhoto && $officeMap,
                ])>
                    <div class="flex flex-col justify-center rounded-3xl border border-brand-sand bg-white/70 p-7 shadow-[0_14px_36px_rgba(31,50,42,0.08)] lg:p-8">
                        <address class="text-lg font-semibold not-italic leading-7 text-slate-800">
                            {{ $officeAddress['line_1'] }}<br>
                            {{ $officeAddress['city_state_zip'] }}@if (filled($officeAddress['country'] ?? null))<br>{{ $officeAddress['country'] }}@endif
                        </address>
                        @if ($officeDirections)
                        <div class="mt-7">
                            <x-site.button-link class="w-full" :href="$officeDirections" variant="outline" arrow external>
                                {{ $content['office']['button_label'] }}
                            </x-site.button-link>
                        </div>
                        @endif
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

                    @if ($officeMap && ! ($adminPreview ?? false))
                        <div @class([
                            'overflow-hidden rounded-3xl border border-brand-sand bg-white shadow-[0_14px_36px_rgba(31,50,42,0.1)]',
                            'aspect-[16/11]' => $hasOfficePhoto,
                            'aspect-video' => ! $hasOfficePhoto,
                        ])>
                            <iframe
                                class="size-full"
                                src="{{ $officeMap }}"
                                title="Google Map showing Falola Psychiatry Practice"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                            ></iframe>
                        </div>
                    @else
                        @if (($cmsEditorPreview ?? false) && $officeMap)
                            <div class="grid min-h-44 place-items-center rounded-3xl border border-brand-sand bg-white/70 px-5 text-center text-sm text-brand-green">
                                @if (isset($contactDetails)) Google Maps preview for {{ $officeAddress['full'] }} @else The map appears on the public homepage. @endif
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
