@props(['label', 'items'])

<div @class(['border-t border-white/30 pt-3' => $label !== 'Website Content'])>
    <div class="admin-sidebar-heading admin-sidebar-label flex items-center justify-between gap-2 px-3 pb-1">
        <p class="text-[0.6875rem] font-bold tracking-[.1em] text-white uppercase">{{ $label }}</p>
        <span class="text-[0.625rem] font-semibold tracking-wide text-emerald-100/80">Upcoming</span>
    </div>
    @foreach ($items as [$icon, $name])
        @php
            $children = $items[$loop->index][2] ?? [];
            $destination = $items[$loop->index][3] ?? null;
        @endphp
        @if ($destination)
            <a href="{{ route($destination) }}" @if (request()->routeIs('admin.homepage.*')) aria-current="page" @endif class="admin-sidebar-link hover:bg-white/10" title="{{ $name }}">
                <x-admin.icon :name="$icon" />
                <span class="admin-sidebar-label">{{ $name }}</span>
            </a>
        @elseif ($children === [])
            <span role="link" aria-disabled="true" class="admin-sidebar-link text-emerald-50/85" title="{{ $name }} (upcoming)">
                <x-admin.icon :name="$icon" />
                <span class="admin-sidebar-label">{{ $name }}<span class="sr-only"> (upcoming)</span></span>
            </span>
        @else
            <details class="group">
                <summary class="admin-sidebar-link cursor-pointer text-emerald-50/85 hover:bg-white/10" title="{{ $name }} (upcoming)" @click="if (collapsed && window.matchMedia('(min-width: 1024px)').matches) toggleSidebar()">
                    <x-admin.icon :name="$icon" />
                    <span class="admin-sidebar-label flex-1">{{ $name }}<span class="sr-only"> (upcoming)</span></span>
                    <x-admin.icon name="chevron" class="admin-sidebar-label size-3 group-open:rotate-180" />
                </summary>
                <ul class="admin-sidebar-submenu ml-5 grid gap-1 border-l border-emerald-100/30 py-1 pl-4 text-xs text-emerald-50/85">
                    @foreach ($children as $child)
                        <li><span role="link" aria-disabled="true">{{ $child }} <span class="sr-only">(upcoming)</span></span></li>
                    @endforeach
                </ul>
            </details>
        @endif
    @endforeach
</div>
