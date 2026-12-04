@extends(($adminPreview ?? false) ? 'admin.preview-layout' : 'layouts.app')

@section('title', 'Services | Falola Psychiatry Practice')
@section('meta_description', 'Explore the areas of mental health care listed by Falola Psychiatry Practice, including telepsychiatry for patients located in Alabama.')

@php($services = \App\Support\ServicesContent::cards($content['listing']))

@section('content')
    <section id="services-introduction" class="overflow-hidden bg-brand-ivory">
        <div class="mx-auto grid max-w-[90rem] lg:min-h-[25rem] lg:grid-cols-[0.9fr_1.1fr]">
            <div class="flex items-center px-5 py-14 sm:px-8 lg:px-14 lg:py-12 xl:px-20">
                <div class="max-w-xl">
                    <h1 class="text-balance font-serif text-5xl font-normal leading-[0.98] tracking-[-0.035em] text-brand-green sm:text-6xl lg:text-[3.75rem]">
                        {{ $content['introduction']['heading'] }}
                    </h1>
                    <p class="mt-5 max-w-lg text-base leading-7 text-slate-800 sm:text-[1.0625rem]">
                        {{ $content['introduction']['description'] }}
                    </p>
                    <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                        <x-site.button-link :href="route('appointments')" icon="calendar">
                            {{ $content['introduction']['primary_label'] }}
                        </x-site.button-link>
                        <x-site.button-link :href="route('about')" variant="outline" arrow>
                            {{ $content['introduction']['secondary_label'] }}
                        </x-site.button-link>
                    </div>
                </div>
            </div>

            <div class="h-72 overflow-hidden sm:h-96 lg:h-auto">
                @if ($content['introduction']['image'])
                    <img
                        class="size-full object-cover object-[58%_48%]"
                        style="object-position: {{ (int) $content['introduction']['position_x'] }}% {{ (int) $content['introduction']['position_y'] }}%"
                        src="{{ $imageUrl($content['introduction']['image']) }}"
                        alt="{{ $content['introduction']['image']['alt'] }}"
                        width="1800"
                        height="1200"
                        fetchpriority="high"
                    >
                @endif
            </div>
        </div>
    </section>

    <section id="services-listing" class="bg-white">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 lg:px-10 lg:py-20">
            <div class="mx-auto max-w-3xl text-center">
                <h2 class="text-balance font-serif text-4xl font-normal leading-tight tracking-[-0.025em] text-brand-green sm:text-5xl">
                    {{ $content['listing']['heading'] }}
                </h2>
                <p class="mt-4 text-base leading-7 text-slate-700 sm:text-[1.0625rem]">
                    {{ $content['listing']['description'] }}
                </p>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-5 xl:grid-cols-2 xl:gap-6">
                @foreach ($services as $service)
                    <x-site.service-overview-card
                        :name="$service['name']"
                        :slug="$service['slug']"
                        :description="$service['description']"
                        :image="$service['image']"
                        :alt="$service['alt']"
                        :position="$service['position']"
                    />
                @endforeach
            </div>
        </div>
    </section>

    @if ($content['telepsychiatry']['visible'])
        <section id="services-telepsychiatry" class="bg-white px-5 pb-16 sm:px-8 lg:px-10 lg:pb-20">
            <div class="mx-auto grid max-w-6xl overflow-hidden rounded-3xl bg-brand-green shadow-[0_18px_45px_rgba(0,61,45,0.18)] lg:grid-cols-[1.05fr_0.95fr]">
                <div class="aspect-video lg:aspect-auto lg:min-h-[21rem]">
                    @if ($content['telepsychiatry']['image'])
                        <img
                            class="size-full object-cover"
                            style="object-position: {{ (int) $content['telepsychiatry']['position_x'] }}% {{ (int) $content['telepsychiatry']['position_y'] }}%"
                            src="{{ $imageUrl($content['telepsychiatry']['image']) }}"
                            alt="{{ $content['telepsychiatry']['image']['alt'] }}"
                            width="1200"
                            height="720"
                            loading="lazy"
                        >
                    @endif
                </div>

                <div class="flex items-center px-7 py-10 text-white sm:px-10 lg:px-12 lg:py-12">
                    <div>
                        <h2 class="text-balance font-serif text-4xl font-normal leading-tight tracking-[-0.02em] lg:text-[2.75rem]">
                            {{ $content['telepsychiatry']['heading'] }}
                        </h2>
                        <p class="mt-4 max-w-xl text-base leading-7 text-white/85 sm:text-lg">
                            {{ $content['telepsychiatry']['description'] }}
                        </p>
                        <div class="mt-7">
                            <x-site.button-link :href="route('telepsychiatry')" variant="light" arrow>
                                {{ $content['telepsychiatry']['primary_label'] }}
                            </x-site.button-link>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($content['appointment']['visible'])
        <section id="services-appointment" class="relative isolate overflow-hidden">
            @if ($content['appointment']['image'])
                <img
                    class="absolute inset-0 -z-20 size-full object-cover object-center"
                    style="object-position: {{ (int) $content['appointment']['position_x'] }}% {{ (int) $content['appointment']['position_y'] }}%"
                    src="{{ $imageUrl($content['appointment']['image']) }}"
                    alt=""
                    width="2172"
                    height="724"
                    loading="lazy"
                >
            @endif
            <div class="absolute inset-0 -z-10 bg-brand-ivory/70 backdrop-blur-[1px]"></div>

            <div class="mx-auto flex max-w-7xl items-center justify-center px-5 py-16 text-center sm:px-8 lg:px-10">
                <div class="max-w-2xl">
                    <h2 class="text-balance font-serif text-5xl font-normal tracking-[-0.03em] text-brand-green">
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
