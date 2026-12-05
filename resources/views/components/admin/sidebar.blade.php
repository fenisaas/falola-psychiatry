@props(['mobile' => false])

@php
    $content = [
        ['home', 'Homepage', [], 'admin.homepage.edit'],
        ['person', 'About the Practice', [], 'admin.about.edit'],
        ['layers', 'Services', ['admin.services.edit' => 'Services Overview', 'admin.services.index' => 'All Services', 'admin.services.individual' => 'Individual Services']],
        ['video', 'Telepsychiatry', [], 'admin.telepsychiatry.edit'],
        ['file', 'Patient Information', [], 'admin.patient-information.edit'],
        ['clipboard', 'Office Fees & Policies', [], 'admin.office-fees-policies.edit'],
        ['quote', 'Testimonials', [], 'admin.testimonials.index'],
        ['shield', 'Accepted Insurance', [], 'admin.insurance.index'],
        ['image', 'Media Library', [], 'admin.media.index'],
    ];
    $configuration = [
        ['settings', 'Website Settings', [], 'admin.website-settings.edit'],
        ['calendar', 'Appointment Integration', [], 'admin.appointment-integration.edit'],
        ['pin', 'Contact & Office Information', [], 'admin.contact-information.edit'],
    ];
@endphp

<div class="grid gap-3 px-4 pt-1 pb-5">
    <div class="relative grid justify-items-center gap-1 border-b border-white/30 px-1 pb-4">
        <a href="{{ route('admin.dashboard') }}" aria-label="Falola Psychiatry admin dashboard" class="rounded-md">
            <x-admin.brand light class="size-[5.75rem]" />
        </a>
        <p class="admin-sidebar-label text-center text-sm font-semibold text-white">Website Administration</p>
        @if ($mobile)
            <button type="button" class="absolute top-1 right-0 grid size-10 place-items-center rounded-lg hover:bg-white/12" aria-label="Close navigation" @click="$refs.drawer.close()">
                <x-admin.icon name="close" />
            </button>
        @endif
    </div>

    <nav class="grid gap-3" aria-label="Administration">
        <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif class="admin-sidebar-link hover:bg-white/10" title="Dashboard">
            <x-admin.icon name="home" />
            <span class="admin-sidebar-label">Dashboard</span>
        </a>

        <x-admin.sidebar-group label="Website Content" :items="$content" />

        <x-admin.sidebar-group label="Configuration" :items="$configuration" />

        @can('manage-administrators')
            <div class="border-t border-white/30 pt-3">
                <p class="admin-sidebar-heading admin-sidebar-label px-3 pb-1 text-[0.6875rem] font-bold tracking-[.1em] text-white uppercase">Administration</p>
                <a href="{{ route('admin.administrators.index') }}" @if (request()->routeIs('admin.administrators.*')) aria-current="page" @endif class="admin-sidebar-link hover:bg-white/10" title="Admin Users">
                    <x-admin.icon name="users" />
                    <span class="admin-sidebar-label">Admin Users</span>
                </a>
                <a href="{{ route('admin.activity.index') }}" @if (request()->routeIs('admin.activity.*')) aria-current="page" @endif class="admin-sidebar-link hover:bg-white/10" title="Activity Logs">
                    <x-admin.icon name="history" />
                    <span class="admin-sidebar-label">Activity Logs</span>
                </a>
            </div>
        @endcan
    </nav>
</div>
