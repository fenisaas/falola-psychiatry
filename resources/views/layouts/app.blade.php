@php
    $siteSettings = request()->attributes->get('websiteSettings') ?? app(\App\Support\WebsiteSettingsContent::class)->baseline();
    $contactDetails ??= request()->attributes->get('publishedContactDetails') ?? app(\App\Support\ContactInformationContent::class)->unavailable();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="@yield('meta_description', 'Falola Psychiatry Practice')">
        @hasSection('canonical')
            <link rel="canonical" href="@yield('canonical')">
        @endif

        <title>@yield('title', config('app.name'))</title>
        @if ($siteSettings['favicon'])
            <link rel="icon" type="image/png" href="{{ $siteSettings['favicon']['url'] }}">
        @endif

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen overflow-x-hidden bg-brand-ivory font-sans text-slate-900 antialiased">
        <a class="sr-only z-50 rounded bg-white px-4 py-3 text-brand-green focus:not-sr-only focus:fixed focus:left-4 focus:top-4" href="#main-content">
            Skip to content
        </a>

        <x-site.navigation :settings="$siteSettings" :contact-details="$contactDetails" />

        <main id="main-content">
            @if ($siteSettings['degraded'])
                <p class="mx-auto max-w-7xl px-5 py-3 text-sm leading-6 text-brand-green" role="status">Some site links and branding are temporarily unavailable. You can still use the contact, appointment, and patient portal pages.</p>
            @endif
            @yield('content')
        </main>

        <x-site.footer :settings="$siteSettings" :contact-details="$contactDetails" />
    </body>
</html>
