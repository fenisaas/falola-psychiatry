@php($siteSettings ??= request()->attributes->get('websiteSettings') ?? app(\App\Support\WebsiteSettingsContent::class)->baseline())
@php($contactDetails ??= request()->attributes->get('publishedContactDetails'))
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Falola Psychiatry Practice {{ ($previewPageTitle ?? 'Homepage') === 'Homepage' ? 'homepage' : $previewPageTitle }} preview</title>
        @if ($siteSettings['favicon'])
            <link rel="icon" type="image/png" href="{{ $siteSettings['favicon']['url'] }}">
        @endif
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
    <body class="bg-brand-ivory font-sans text-slate-900 antialiased" @unless ($interactivePreview ?? false) inert @endunless>
        @if ($interactivePreview ?? false) <div class="contents" inert> @endif
        <x-site.navigation :settings="$siteSettings" :contact-details="$contactDetails ?? null" :preview-menu="$previewMenuOpen ?? false" :integration-preview="$integrationPreview ?? false" :preview-portal-url="($integrationPreview ?? false) ? $patientPortalUrl : null" />
        @if ($interactivePreview ?? false) </div> @endif
        <main id="main-content">@yield('content')</main>
        @if ($interactivePreview ?? false) <div class="contents" inert> @endif
        <x-site.footer :settings="$siteSettings" :contact-details="$contactDetails ?? null" />
        @if ($interactivePreview ?? false) </div> @endif
    </body>
</html>
