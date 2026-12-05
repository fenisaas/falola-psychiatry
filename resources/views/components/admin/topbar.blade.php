@props(['administrator'])

@php
    $practicePages = ['telepsychiatry' => 'Telepsychiatry', 'patient-information' => 'Patient Information', 'office-fees-policies' => 'Office Fees & Policies'];
    $practicePage = $practicePages[explode('.', request()->route()?->getName() ?? '')[1] ?? ''] ?? null;
    $aboutEditor = request()->routeIs('admin.about.*');
    $servicesEditor = request()->routeIs('admin.services.edit', 'admin.services.history');
@endphp

<header class="relative z-20 flex min-h-16 items-center justify-between gap-2 border-b border-admin-line bg-white/95 px-3.5 sm:gap-4 sm:px-6 xl:px-8 2xl:px-10">
    <div class="flex min-w-0 items-center gap-2">
        <button type="button" class="grid size-10 shrink-0 place-items-center rounded-lg text-admin-forest hover:bg-admin-mint lg:hidden" aria-label="Open navigation" aria-controls="admin-mobile-drawer" :aria-expanded="drawerOpen.toString()" @click="openDrawer()">
            <x-admin.icon name="menu" />
        </button>
        <button type="button" class="hidden size-10 place-items-center rounded-lg text-admin-forest hover:bg-admin-mint lg:grid" aria-label="Toggle sidebar" aria-controls="admin-sidebar" :aria-expanded="(!collapsed).toString()" @click="toggleSidebar()">
            <x-admin.icon name="panel" />
        </button>
        @if (request()->routeIs('admin.appointment-integration.*'))
            <span class="min-w-0 truncate text-xs font-semibold text-admin-deep sm:text-sm">Appointment Integration</span>
        @elseif (request()->routeIs('admin.contact-information.*'))
            <span class="min-w-0 truncate text-xs font-semibold text-admin-deep sm:text-sm">Contact &amp; Office Information</span>
        @elseif (request()->routeIs('admin.website-settings.*'))
            <span class="min-w-0 truncate text-xs font-semibold text-admin-deep sm:text-sm">Website Settings</span>
        @elseif (request()->routeIs('admin.media.*'))
            <span class="min-w-0 truncate text-xs font-semibold text-admin-deep sm:text-sm">Media Library</span>
        @elseif (request()->routeIs('admin.insurance.*'))
            <span class="min-w-0 truncate text-xs font-semibold text-admin-deep sm:text-sm">Accepted Insurance Management</span>
        @elseif (request()->routeIs('admin.service.*'))
            <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-2 text-xs font-bold text-admin-deep sm:text-sm">
                <a href="{{ route('admin.services.index') }}" class="shrink-0 text-admin-forest hover:underline">
                    <span class="sm:hidden">Services</span><span class="hidden sm:inline">Services Management</span>
                </a>
                <x-admin.icon name="chevron-right" class="hidden size-3.5 shrink-0 md:block" />
                <a href="{{ route('admin.services.individual') }}" class="hidden shrink-0 hover:underline md:block">Individual Services</a>
                <x-admin.icon name="chevron-right" class="hidden size-3.5 shrink-0 xl:block" />
                <span aria-current="page" class="hidden shrink-0 font-serif text-base xl:block">Edit Service</span>
            </nav>
        @elseif ($servicesEditor)
            <a href="{{ route('admin.services.index') }}" aria-label="Back to Services Management" class="grid size-8 shrink-0 place-items-center gap-1.5 rounded-sm text-xs font-bold whitespace-nowrap text-admin-forest hover:underline sm:flex sm:size-auto">
                <x-admin.icon name="arrow" class="size-3.5 rotate-180" /> <span class="hidden sm:inline">Back to Services</span>
            </a>
            <span class="truncate text-xs font-bold text-admin-ink sm:ml-2 sm:border-l sm:border-admin-line sm:pl-3">Services Overview</span>
        @elseif ($practicePage || request()->routeIs('admin.homepage.*', 'admin.about.*'))
            <a href="{{ route('admin.dashboard') }}" aria-label="Back to Dashboard" class="items-center gap-1.5 rounded-sm text-xs font-bold whitespace-nowrap text-admin-forest hover:underline sm:flex {{ ($aboutEditor || $practicePage) ? 'grid size-8 shrink-0 place-items-center sm:size-auto' : 'hidden' }}">
                <x-admin.icon name="arrow" class="size-3.5 rotate-180" /> <span class="hidden sm:inline">Back to Dashboard</span>
            </a>
            <span class="truncate text-xs font-bold text-admin-ink sm:ml-2 sm:border-l sm:border-admin-line sm:pl-3">{{ $practicePage ?? ($aboutEditor ? 'About the Practice' : 'Homepage') }}</span>
        @else
            <span class="truncate text-xs font-bold tracking-wide text-admin-deep sm:text-sm lg:hidden">Website Administration</span>
        @endif
    </div>

    <div class="flex shrink-0 items-center gap-1 sm:gap-3 lg:gap-5">
        <x-admin.dropdown label="Administrator account" class="sm:border-l sm:border-admin-line sm:pl-3 lg:pl-5">
            <x-slot:trigger class="gap-2 px-1 sm:gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-admin-forest text-xs font-bold text-white sm:size-10 sm:text-sm">{{ $administrator->initials() }}</span>
                <span class="hidden max-w-48 min-w-0 text-left leading-tight sm:grid">
                    <span class="truncate text-sm font-bold">{{ $administrator->name }}</span>
                    <span class="text-xs text-admin-muted">{{ $administrator->role->label() }}</span>
                </span>
                <x-admin.icon name="chevron" class="hidden size-4 sm:block" />
            </x-slot:trigger>
            <div class="border-b border-admin-line px-2 py-2 sm:hidden">
                <p class="break-words font-bold">{{ $administrator->name }}</p>
                <p class="text-xs text-admin-muted">{{ $administrator->role->label() }}</p>
            </div>
            <a class="flex min-h-10 items-center gap-2 rounded-lg px-2 hover:bg-admin-mint" href="{{ route('admin.profile') }}"><x-admin.icon name="person" class="size-4" /> Profile</a>
            <a class="flex min-h-10 items-center gap-2 rounded-lg px-2 hover:bg-admin-mint" href="{{ route('admin.profile') }}#account-security"><x-admin.icon name="lock" class="size-4" /> Account security</a>
            <form method="POST" action="{{ route('admin.logout') }}" class="border-t border-admin-line pt-1">
                @csrf
                <button type="submit" class="flex min-h-10 w-full cursor-pointer items-center gap-2 rounded-lg px-2 text-left hover:bg-admin-mint">
                    <x-admin.icon name="logout" class="size-4" /> Sign out
                </button>
            </form>
        </x-admin.dropdown>
    </div>
</header>
