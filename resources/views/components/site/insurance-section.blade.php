    @if ($section['visible'] && $providers !== [])
        <section id="homepage-insurance" class="border-y border-brand-sand/70 bg-brand-beige">
            <div class="mx-auto grid max-w-7xl gap-8 px-5 py-10 sm:px-8 sm:py-11 lg:grid-cols-[0.75fr_1.75fr] lg:items-center lg:gap-12 lg:px-10 lg:py-10">
                <div class="lg:border-r lg:border-brand-green/30 lg:pr-12">
                    <h2 class="font-serif text-4xl font-normal leading-none tracking-[-0.025em] text-brand-green lg:text-[2.75rem]">
                        {{ $section['heading'] }}
                    </h2>
                    <p class="mt-5 max-w-sm text-base leading-7 text-slate-700">
                        {{ $section['description'] }}
                    </p>
                </div>

                <div>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
                        @foreach ($providers as $provider)
                            <x-site.insurance-logo :name="$provider['name']" :badge="$provider['badge']" :image="$provider['image']" :alt="$provider['alt']" />
                        @endforeach
                    </div>
                    <p class="mt-4 text-[0.8125rem] leading-5 text-slate-600">
                        {{ $section['disclaimer'] }}
                    </p>
                </div>
            </div>
        </section>
    @endif
