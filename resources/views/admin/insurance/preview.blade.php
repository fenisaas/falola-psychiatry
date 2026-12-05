<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Accepted Insurance Website Preview</title>
        @fonts
        @vite('resources/css/app.css')
    </head>
    <body class="bg-brand-ivory font-sans text-slate-900 antialiased" inert>
        <main data-insurance-preview>
            @if ($homepageHidden)
                <p class="bg-brand-beige px-5 py-3 text-center text-sm text-brand-green">The insurance section is currently hidden on the homepage.</p>
            @endif
            @if ($providers !== [])
                @include('components.site.insurance-section', ['section' => array_replace($section, ['visible' => true])])
            @else
                <p class="px-5 py-12 text-center text-brand-green">There are no insurance providers to preview.</p>
            @endif
        </main>
    </body>
</html>
