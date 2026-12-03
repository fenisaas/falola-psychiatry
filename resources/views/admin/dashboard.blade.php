@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
    <x-admin.page-heading :title="$greeting.', '.$administrator->name" description="Manage your website content, updates and practice information.">
        <div class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-admin-line bg-white px-3.5 text-sm font-semibold">
            <x-admin.icon name="calendar" class="size-[1.125rem] text-admin-forest" />
            <time datetime="{{ $now->toDateString() }}">{{ $now->format('D, M j, Y') }}</time>
        </div>
    </x-admin.page-heading>

    @php
        $metrics = [
            ['eye', 'Website Visits', null, 'Last 30 days'],
            ['users', 'Page Views', null, 'Last 30 days'],
            ['file', 'Published Pages', $publishedPages, 'Public routes and service pages'],
            ['image', 'Media Files', $mediaFiles, 'Images bundled with the website'],
        ];

        $actions = [
            ['pencil', 'Edit Homepage', route('admin.homepage.edit')],
            ['image', 'Manage Images', null],
            ['plus-circle', 'Add Testimonial', null],
            ['star', 'Update Insurance', null],
        ];
    @endphp

    <section class="mb-6 grid gap-3 min-[375px]:grid-cols-2 sm:gap-4 xl:mb-7 xl:grid-cols-4" aria-label="Website metrics">
        @foreach ($metrics as [$icon, $label, $value, $definition])
            <x-admin.card class="grid min-h-26 gap-2.5 bg-white/90 p-3.5 sm:min-h-32 sm:gap-3 sm:px-5 sm:py-4">
                <div class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                    <span class="admin-icon-tile size-9 sm:size-11"><x-admin.icon :name="$icon" class="size-5 sm:size-6" /></span>
                    <div class="min-w-0">
                        <h2 class="text-sm leading-tight font-bold">{{ $label }}</h2>
                        @if ($value === null)
                            <p class="mt-0.5 text-xs text-admin-muted">{{ $definition }}</p>
                        @endif
                    </div>
                </div>
                @if ($value === null)
                    <div class="flex min-h-8 items-center gap-2">
                        <span class="size-1.5 rounded-full bg-stone-400" aria-hidden="true"></span>
                        <p class="text-sm font-semibold text-admin-muted">Not configured</p>
                    </div>
                @else
                    <div class="flex min-h-8 flex-wrap items-center gap-x-3 gap-y-0.5">
                        <p class="text-[1.65rem] leading-none font-bold tracking-tight" data-metric="{{ $icon }}">{{ number_format($value) }}</p>
                        <p class="max-w-36 text-xs leading-tight text-admin-muted">{{ $definition }}</p>
                    </div>
                @endif
            </x-admin.card>
        @endforeach
    </section>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,.87fr)_minmax(0,1.13fr)] xl:gap-6">
        <div class="contents xl:flex xl:min-w-0 xl:flex-col xl:gap-5">
            <x-admin.card title="Quick Actions" class="order-1">
                <div class="grid gap-3 min-[375px]:grid-cols-2">
                    @foreach ($actions as [$icon, $label, $href])
                        @php($tag = $href ? 'a' : 'div')
                        <{{ $tag }} @if ($href) href="{{ $href }}" @else role="group" aria-label="{{ $label }} (upcoming)" @endif @class(['flex min-h-14 items-center gap-2.5 rounded-xl border border-admin-line bg-linear-to-b from-white to-stone-50 px-3 py-2.5 sm:gap-3', 'hover:border-admin-forest/40 hover:bg-admin-mint' => $href])>
                            <x-admin.icon :name="$icon" class="size-6 text-admin-forest" />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm leading-tight font-bold">{{ $label }}</p>
                                @unless ($href)
                                    <p class="mt-0.5 text-[0.6875rem] font-medium text-admin-muted">Upcoming</p>
                                @endunless
                            </div>
                            <x-admin.icon name="arrow" class="size-4 text-admin-forest/60 min-[375px]:max-sm:hidden" />
                        </{{ $tag }}>
                    @endforeach
                </div>
            </x-admin.card>

            <x-admin.card title="Recent Updates" class="order-3 flex flex-col xl:flex-1">
                @can('view-admin-activity')
                    <x-slot:action>
                        <a href="{{ route('admin.activity.index') }}" class="rounded-sm pt-1 text-sm font-bold text-admin-forest hover:underline">View All</a>
                    </x-slot:action>
                @endcan
                @if ($recentActivity->isEmpty())
                    <x-admin.empty-state title="No content updates yet" description="Drafts and publications will appear here when website editing begins." class="min-h-40 flex-1 xl:min-h-52" />
                @else
                    <ul class="divide-y divide-admin-line border-y border-admin-line">
                        @foreach ($recentActivity as $activity)
                            @php($updated = $activity->created_at->copy()->timezone(config('admin.timezone')))
                            <li class="flex flex-wrap items-center gap-x-3 gap-y-2 px-1 py-3">
                                <span class="admin-icon-tile"><x-admin.icon name="file" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="break-words text-sm font-bold">{{ $activity->subject }}</p>
                                    <p class="text-xs leading-5 text-admin-muted">{{ $activity->action }} by {{ $activity->actor_name }} · <time datetime="{{ $updated->toIso8601String() }}">{{ $updated->format('M j, Y, g:i A T') }}</time></p>
                                </div>
                                @if ($activity->publication_status)
                                    <x-admin.status :tone="$activity->publication_status === 'published' ? 'success' : 'pending'">{{ ucfirst($activity->publication_status) }}</x-admin.status>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-admin.card>
        </div>

        <div class="contents xl:flex xl:min-w-0 xl:flex-col xl:gap-5">
            <x-admin.card title="Website Preview" description="See how your website looks to visitors." class="order-2 sm:py-4">
                <x-slot:action>
                    <x-admin.button variant="outline" icon="external" :href="route('home')" target="_blank" rel="noopener noreferrer">Open Website</x-admin.button>
                </x-slot:action>

                <div class="admin-preview relative isolate overflow-hidden rounded-xl border border-admin-line bg-admin-workspace" x-data="adminPreview">
                    <x-admin.loading label="Loading homepage preview" class="absolute inset-0 z-10 bg-admin-workspace" x-show="loading" x-cloak />
                    <iframe
                        title="Read-only preview of the public homepage"
                        :src="$el.dataset.source"
                        data-source="{{ route('admin.preview', absolute: false) }}"
                        sandbox="allow-same-origin"
                        referrerpolicy="no-referrer"
                        tabindex="-1"
                        @load="loading = false"
                    ></iframe>
                    <noscript><p class="absolute inset-0 grid place-items-center p-3 text-center text-sm text-admin-muted">Use Open Website to view the homepage.</p></noscript>
                </div>
            </x-admin.card>

            <x-admin.card class="order-4" aria-labelledby="website-checklist-heading">
                <div class="grid gap-4 min-[560px]:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                    <div class="grid min-w-0 grid-rows-[auto_1fr] gap-3">
                        <h2 id="website-checklist-heading" class="font-serif text-[1.6rem] leading-tight tracking-[-.025em] text-admin-deep">Website Checklist</h2>
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="grid size-[5.25rem] shrink-0 place-items-center rounded-full p-2 sm:size-23 2xl:size-25" style="background: conic-gradient(#007455 {{ $completion }}%, #e4eee6 0)" aria-hidden="true">
                                <span class="grid size-full place-items-center rounded-full bg-white font-serif text-[1.55rem] tracking-tight text-admin-deep">{{ $completion }}%</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-base leading-tight font-bold">{{ $completeItems }} of {{ count($checklist) }} checks complete</p>
                                <p class="mt-1 text-xs leading-5 text-admin-muted">Content availability and technical setup.</p>
                            </div>
                        </div>
                    </div>
                    <ul class="grid content-center gap-2 min-[560px]:border-l min-[560px]:border-admin-line min-[560px]:py-2 min-[560px]:pl-4" aria-label="Website checklist items">
                        @foreach ($checklist as $item)
                            <li class="flex min-w-0 items-start gap-2">
                                <span @class([
                                    'mt-0.5 grid size-[1.05rem] shrink-0 place-items-center rounded-full',
                                    'bg-[#007455] text-white' => $item['tone'] === 'success',
                                    'bg-amber-100 text-amber-900' => $item['tone'] === 'pending',
                                    'bg-stone-200 text-admin-muted' => $item['tone'] === 'missing',
                                ])><x-admin.icon :name="match ($item['tone']) { 'success' => 'check', 'pending' => 'clock', default => 'alert' }" class="size-3" /></span>
                                <span class="min-w-0 text-[0.8125rem] leading-tight font-semibold">
                                    {{ $item['label'] }}
                                    <span @class([
                                        'text-[0.6875rem] leading-tight font-medium',
                                        'ml-1 text-admin-muted' => $item['complete'],
                                        'mt-0.5 block text-amber-900' => !$item['complete'],
                                    ])>{{ $item['state'] }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </x-admin.card>
        </div>
    </div>
@endsection
