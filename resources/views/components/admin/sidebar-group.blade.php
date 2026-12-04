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
            $linkedChildren = ! array_is_list($children);
            $activeGroup = $linkedChildren && request()->routeIs('admin.services.*');
        @endphp
        @if ($destination)
            <a href="{{ route($destination) }}" @if (request()->routeIs(\Illuminate\Support\Str::beforeLast($destination, '.').'.*')) aria-current="page" @endif class="admin-sidebar-link hover:bg-white/10" title="{{ $name }}">
                <x-admin.icon :name="$icon" />
                <span class="admin-sidebar-label">{{ $name }}</span>
            </a>
        @elseif ($children === [])
            <span role="link" aria-disabled="true" class="admin-sidebar-link text-emerald-50/85" title="{{ $name }} (upcoming)">
                <x-admin.icon :name="$icon" />
                <span class="admin-sidebar-label">{{ $name }}<span class="sr-only"> (upcoming)</span></span>
            </span>
        @else
            <details class="group" @if ($activeGroup) open @endif>
                <summary @class(['admin-sidebar-link cursor-pointer text-emerald-50/85 hover:bg-white/10', 'bg-white/20 text-white' => $activeGroup]) title="{{ $name }}{{ $linkedChildren ? '' : ' (upcoming)' }}" @click="if (collapsed && window.matchMedia('(min-width: 1024px)').matches) toggleSidebar()">
                    <x-admin.icon :name="$icon" />
                    <span class="admin-sidebar-label flex-1">{{ $name }}@unless ($linkedChildren)<span class="sr-only"> (upcoming)</span>@endunless</span>
                    <x-admin.icon name="chevron" class="admin-sidebar-label size-3 group-open:rotate-180" />
                </summary>
                <ul class="admin-sidebar-submenu ml-5 grid gap-1 border-l border-emerald-100/30 py-1 pl-4 text-xs text-emerald-50/85">
                    @foreach ($children as $route => $child)
                        @if ($linkedChildren)
                            @php($active = request()->routeIs($route) || ($route === 'admin.services.edit' && $activeGroup && ! request()->routeIs('admin.services.index')))
                            <li><a href="{{ route($route) }}" @if ($active) aria-current="page" @endif class="block rounded-sm px-1.5 py-1.5 hover:bg-white/10 aria-[current=page]:font-bold aria-[current=page]:text-white">{{ $child }}</a></li>
                        @else
                            <li><span role="link" aria-disabled="true">{{ $child }} <span class="sr-only">(upcoming)</span></span></li>
                        @endif
                    @endforeach
                </ul>
            </details>
        @endif
    @endforeach
</div>
