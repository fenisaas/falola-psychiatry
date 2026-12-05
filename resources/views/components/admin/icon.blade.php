@props(['name'])

<svg {{ $attributes->class('size-5 shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('home') <path d="m3 10 9-7 9 7M5 9v11h5v-6h4v6h5V9"/> @break
        @case('person') <circle cx="12" cy="7" r="4"/><path d="M4 22v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2z"/> @break
        @case('layers') <path d="m12 3 9 5-9 5-9-5 9-5ZM3 12l9 5 9-5M3 16l9 5 9-5"/> @break
        @case('video') <rect x="3" y="5" width="13" height="14" rx="2"/><path d="m16 10 5-3v10l-5-3"/> @break
        @case('file') <path d="M6 2h8l5 5v15H6zM14 2v6h5M9 12h7m-7 4h7"/> @break
        @case('clipboard') <rect x="5" y="5" width="14" height="17" rx="2"/><rect x="9" y="2" width="6" height="5" rx="1"/><path d="M9 12h6m-6 4h6"/> @break
        @case('quote') <path d="M10 6H7a4 4 0 0 0-4 4v3h6v-3H5m4 3c0 3-2 4.5-4 5m16-12h-3a4 4 0 0 0-4 4v3h6v-3h-4m4 3c0 3-2 4.5-4 5"/> @break
        @case('star') <path d="m12 2 3 6 7 .9-5 4.9 1.2 7L12 17.5l-6.2 3.3 1.2-7L2 8.9 9 8z"/> @break
        @case('shield') <path d="M12 22c5-2 8-5 8-11V6l-8-4-8 4v5c0 6 3 9 8 11Z"/> @break
        @case('image') <rect x="2.5" y="3" width="19" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m3 17 5-5 3.5 3 4-5 6 6"/> @break
        @case('grid') <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/> @break
        @case('link') <path d="m10 13 4-4m-6 6-1.5 1.5a3.5 3.5 0 0 1-5-5l5-5a3.5 3.5 0 0 1 5 0m4 3 1.5-1.5a3.5 3.5 0 0 1 5 5l-5 5a3.5 3.5 0 0 1-5 0"/> @break
        @case('upload') <path d="M12 16V3m-5 5 5-5 5 5M4 15v5h16v-5"/> @break
        @case('download') <path d="M12 3v13m-5-5 5 5 5-5M4 15v5h16v-5"/> @break
        @case('trash') <path d="M4 6h16M9 6V3h6v3m-9 0 1 15h10l1-15M10 10v7m4-7v7"/> @break
        @case('settings') <path d="M10 3h4l.7 2.6 2 .9 2.5-1.1 2 3.5-1.9 2 .2 2.3 2 1.9-2 3.5-2.7-.8-2 .9-.8 2.3h-4l-.7-2.6-2-.9-2.5 1.1-2-3.5 1.9-2-.2-2.3-2-1.9 2-3.5 2.7.8 2-.9z"/><circle cx="12" cy="12" r="3"/> @break
        @case('calendar') <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v5m10-5v5M3 10h18m-13 5h2"/> @break
        @case('pin') <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/> @break
        @case('search') <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/> @break
        @case('users') <circle cx="9" cy="7" r="3.5"/><path d="M2 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2Zm15-17a3.5 3.5 0 1 1 0 7m2 3a5 5 0 0 1 3 5v2"/> @break
        @case('history') <path d="M3 12a9 9 0 1 1 2.6 6.4M3 5v7h7m2-5v5l4 2"/> @break
        @case('eye') <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/> @break
        @case('pencil') <path d="m4 16-1 5 5-1 12-12a2.8 2.8 0 0 0-4-4L4 16Zm10-10 4 4"/> @break
        @case('plus-circle') <circle cx="12" cy="12" r="9"/><path d="M12 8v8m-4-4h8"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('arrow') <path d="M4 12h15m-6-6 6 6-6 6"/> @break
        @case('external') <path d="M14 3h7v7m0-7-9 9m8 1v7H4V4h7"/> @break
        @case('check') <path d="m5 12 4 4 10-9"/> @break
        @case('minus') <path d="M5 12h14"/> @break
        @case('chevron') <path d="m6 9 6 6 6-6"/> @break
        @case('chevron-right') <path d="m9 6 6 6-6 6"/> @break
        @case('bell') <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 8h18c0-1-3-1-3-8m-8 12a2.5 2.5 0 0 0 4 0"/> @break
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
        @case('panel') <rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/> @break
        @case('close') <path d="m6 6 12 12M18 6 6 18"/> @break
        @case('logout') <path d="M10 4H4v16h6m4-12 4 4-4 4m-6-4h12"/> @break
        @case('lock') <rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 5v2"/> @break
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('alert') <circle cx="12" cy="12" r="9"/><path d="M12 7v5m0 4h.01"/> @break
        @case('ellipsis') <path d="M5 12h.01m7 0h.01m7 0h.01" stroke-width="3"/> @break
        @case('monitor') <rect x="2" y="3" width="20" height="14" rx="2"/><path d="M12 17v4m-4 0h8"/> @break
        @case('tablet') <rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/> @break
        @case('mobile') <rect x="7" y="2" width="10" height="20" rx="2"/><path d="M12 18h.01"/> @break
        @case('refresh') <path d="M20 7v5h-5M4 17v-5h5m-4.2-4a8 8 0 0 1 13-2L20 9M4 15l2.2 3a8 8 0 0 0 13-2"/> @break
        @case('grip') <path d="M9 5h.01m6 0h.01M9 12h.01m6 0h.01M9 19h.01m6 0h.01" stroke-width="3"/> @break
        @case('sort') <path d="M7 20V4m-4 4 4-4 4 4m6-4v16m-4-4 4 4 4-4"/> @break
        @case('rocket') <path d="M4 15c2-6 8-10 16-11-1 8-5 14-11 16l-5-5Zm6 4-2 3-3-3m0-4-3-1 3-4 5-1"/><circle cx="15" cy="9" r="2"/> @break
    @endswitch
</svg>
