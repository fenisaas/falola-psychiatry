<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Falola Psychiatry Practice {{ ($previewPageTitle ?? 'Homepage') === 'Homepage' ? 'homepage' : $previewPageTitle }} preview</title>
        @fonts
        @vite('resources/css/app.css')
        @unless ($cmsEditorPreview ?? false)
            <style>
                #main-content { display: flex; flex-direction: column; }
                #main-content > [data-home-hero] { order: -1; }
                html { overflow: hidden; }
            </style>
        @endunless
    </head>
    <body class="bg-brand-ivory font-sans text-slate-900 antialiased" inert>
        <x-site.navigation />
        <main id="main-content">@yield('content')</main>
        <x-site.footer />
    </body>
</html>
