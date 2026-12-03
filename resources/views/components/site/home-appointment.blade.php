@props(['content', 'background'])

<section id="homepage-appointment" class="relative isolate overflow-hidden">
    @if ($background !== '')
        <img
            class="absolute inset-0 -z-20 size-full object-cover object-center"
            src="{{ $background }}"
            alt="{{ $content['image']['alt'] }}"
            width="2172"
            height="724"
            loading="lazy"
        >
    @endif
    <div class="absolute inset-0 -z-10 bg-brand-ivory/70 backdrop-blur-[1px]"></div>

    <div class="mx-auto flex max-w-7xl items-center justify-center px-5 py-14 text-center sm:px-8 lg:px-10">
        <div class="max-w-2xl">
            <h2 class="font-serif text-5xl font-normal tracking-[-0.03em] text-brand-green">{{ $content['heading'] }}</h2>
            <p class="mx-auto mt-3 max-w-xl text-base leading-7 text-slate-800">{{ $content['description'] }}</p>
            <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                <x-site.button-link :href="route('appointments')" icon="calendar">{{ $content['primary_label'] }}</x-site.button-link>
                @if ($content['secondary_visible'])
                    <x-site.button-link :href="route('contact')" variant="outline" icon="phone">{{ $content['secondary_label'] }}</x-site.button-link>
                @endif
            </div>
        </div>
    </div>
</section>
