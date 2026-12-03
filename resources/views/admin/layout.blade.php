<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Dashboard') | Falola Psychiatry Admin</title>
        @fonts
        @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    </head>
    <body class="font-sans text-admin-ink antialiased">
        <a href="#admin-main" class="sr-only z-50 rounded-lg bg-white px-4 py-3 font-semibold text-admin-forest focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Skip to content</a>
        <div class="admin-shell" x-data="adminShell" :data-collapsed="collapsed.toString()">
            <aside id="admin-sidebar" class="admin-sidebar sticky top-0 hidden h-dvh self-start overflow-y-auto text-white lg:block">
                <x-admin.sidebar />
            </aside>

            <dialog
                id="admin-mobile-drawer"
                x-ref="drawer"
                @close="drawerOpen = false"
                @click.self="$refs.drawer.close()"
                aria-label="Administration navigation"
                class="admin-drawer admin-sidebar fixed inset-y-0 left-0 m-0 h-dvh w-full overflow-y-auto text-white"
            >
                <x-admin.sidebar mobile />
            </dialog>

            <div class="admin-content min-w-0">
                <x-admin.topbar :administrator="auth('admin')->user()" />
                <main id="admin-main" class="admin-main" tabindex="-1">
                    @if (session('status'))
                        <x-admin.alert class="mb-5" tone="success">{{ session('status') }}</x-admin.alert>
                    @endif
                    @yield('content')
                </main>
            </div>
        </div>
    </body>
</html>
