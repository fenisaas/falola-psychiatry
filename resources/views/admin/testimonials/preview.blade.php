<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Homepage Testimonials Preview</title>
        @fonts
        @vite('resources/css/app.css')
    </head>
    <body class="bg-brand-ivory font-sans text-slate-900 antialiased">
        <main data-testimonial-preview>
            @if ($homepageHidden)
                <p class="bg-brand-beige px-5 py-3 text-center text-sm text-brand-green">The testimonials section is currently hidden on the homepage.</p>
            @endif
            @if ($testimonials !== [])
                @include('components.site.testimonial-carousel', ['section' => array_replace($section, ['visible' => true, 'autoplay' => false])])
            @else
                <p class="px-5 py-12 text-center text-brand-green">There are no testimonials to preview.</p>
            @endif
        </main>
    </body>
</html>
