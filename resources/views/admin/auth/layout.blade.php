<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') | Falola Psychiatry Admin</title>
        @fonts
        @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    </head>
    <body class="admin-auth-background grid min-h-dvh place-items-center px-3.5 py-8 font-sans text-admin-ink antialiased sm:px-6">
        <main class="w-full max-w-md">
            <div class="mb-5 grid justify-items-center gap-1">
                <x-admin.brand />
                <p class="text-sm font-bold text-admin-deep">Website Administration</p>
            </div>
            <x-admin.card class="p-5 sm:p-7">
                <x-admin.page-heading :title="View::yieldContent('title')" />
                @if (session('status'))
                    <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
                @endif

                @yield('content')
            </x-admin.card>
            <div class="mt-4 text-center">
                @yield('footer')
            </div>
        </main>
    </body>
</html>
