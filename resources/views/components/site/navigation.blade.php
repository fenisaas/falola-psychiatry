@props(['contactDetails' => null, 'settings' => [], 'previewMenu' => false, 'integrationPreview' => false, 'previewPortalUrl' => null])

@php
    $contactPhone = $contactDetails === null ? config('practice.phone') : $contactDetails['phone'];
    $activeRoutes = [
        'home' => ['home', 'admin.preview', 'admin.homepage.preview', 'admin.website-settings.preview'],
        'about' => ['about', 'admin.about.preview'],
        'services.index' => ['services.*', 'admin.services.preview', 'admin.services.published-preview'],
    ];
    $externalPortal = $integrationPreview ? $previewPortalUrl : $patientPortalUrl;
    $portalDestination = $externalPortal ?? ($settings['degraded'] ? route('patient-portal') : null);
@endphp

<header @class(['sticky' => $settings['sticky'], 'top-0 z-40 border-b border-brand-sand/70 bg-white', 'relative' => ! $settings['sticky']]) data-site-header x-data="{ navigationOpen: false }" @keydown.escape.window="if (navigationOpen) { navigationOpen = false; $refs.mobileToggle.focus(); }">
    <nav class="relative mx-auto flex max-w-[90rem] items-center justify-between gap-3 px-4 py-3 sm:px-6 min-[1380px]:min-h-24 min-[1380px]:py-0 lg:px-8" aria-label="Primary navigation">
        <x-site.logo :settings="$settings" class="min-[1380px]:absolute min-[1380px]:left-8 min-[1380px]:top-2" compact />

        <div class="ml-auto hidden items-center gap-6 min-[1380px]:flex min-w-0 pl-56">
            @foreach ($settings['header_links'] as $destination => $label)
                <a class="site-nav-link {{ request()->routeIs(...($activeRoutes[$destination] ?? [$destination])) ? 'site-nav-link-active' : '' }}" href="{{ route($destination) }}">
                    <span class="min-w-0 wrap-anywhere">{{ $label }}</span>
                    @if ($destination === 'services.index')
                        <svg class="size-3 shrink-0" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m3 4.5 3 3 3-3" /></svg>
                    @endif
                </a>
            @endforeach
        </div>

        <button
            class="inline-flex size-11 items-center justify-center rounded-lg border border-brand-green text-brand-green transition hover:bg-brand-green hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-green min-[1380px]:hidden"
            type="button"
            x-ref="mobileToggle"
            aria-controls="mobile-navigation"
            @if ($previewMenu)
                aria-expanded="true"
            @else
                :aria-expanded="navigationOpen"
                @click="navigationOpen = ! navigationOpen"
            @endif
        >
            <span class="sr-only">Toggle navigation</span>
            @unless ($previewMenu)
                <svg class="size-6" x-show="! navigationOpen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" /></svg>
            @endunless
            <svg class="size-6" @unless ($previewMenu) x-show="navigationOpen" x-cloak @endunless viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" /></svg>
        </button>
    </nav>

    <div class="hidden border-t border-brand-sand/60 bg-brand-ivory/55 min-[1380px]:block" data-desktop-action-row>
        <div class="mx-auto flex max-w-[90rem] items-center justify-center gap-4 px-8 py-3">
            @if ($portalDestination !== null)
                <x-site.button-link class="min-w-56" :href="$portalDestination" variant="outline" icon="portal" prominent :external="$externalPortal !== null">
                    {{ $settings['portal_label'] }}
                </x-site.button-link>
            @endif
            <x-site.button-link class="min-w-72" :href="route('appointments')" icon="calendar" prominent>
                {{ $settings['appointment_label'] }}
            </x-site.button-link>
        </div>
    </div>

    <div
        id="mobile-navigation"
        class="absolute inset-x-0 top-full border-y border-brand-sand bg-white px-5 py-6 shadow-xl min-[1380px]:hidden"
        @unless ($previewMenu)
            x-show="navigationOpen"
            x-cloak
            x-transition.opacity.duration.150ms
            @click.outside="navigationOpen = false"
        @endunless
    >
        <div class="mx-auto flex max-w-2xl flex-col gap-1">
            @foreach ($settings['header_links'] as $destination => $label)
                <a class="mobile-nav-link wrap-anywhere" href="{{ route($destination) }}" @click="navigationOpen = false">{{ $label }}</a>
            @endforeach
            @if ($contactPhone)
                <a class="mobile-nav-link" href="{{ $contactPhone['href'] }}">Call {{ $contactPhone['label'] }}</a>
            @endif
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @if ($portalDestination !== null)
                    <x-site.button-link class="w-full" :href="$portalDestination" variant="outline" :external="$externalPortal !== null">
                        {{ $settings['portal_label'] }}
                    </x-site.button-link>
                @endif
                <x-site.button-link class="w-full" :href="route('appointments')" icon="calendar">
                    {{ $settings['appointment_label'] }}
                </x-site.button-link>
            </div>
        </div>
    </div>
</header>
