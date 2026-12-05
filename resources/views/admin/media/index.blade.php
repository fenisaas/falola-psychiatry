@extends('admin.layout')

@section('title', 'Media Library')

@section('content')
<div class="media-library" x-data="mediaLibrary" data-endpoints="{{ json_encode($endpoints, JSON_THROW_ON_ERROR) }}" data-asset-base="{{ route('admin.media.index', absolute: false) }}">
    <header class="media-page-heading">
        <div>
            <h1 class="font-serif text-[2rem] leading-tight tracking-tight text-admin-deep sm:text-[2.35rem]">Media Library</h1>
            <p class="mt-0.5 text-sm text-admin-muted sm:text-base">Manage website images and media assets used across your website.</p>
        </div>
        <div class="flex flex-wrap gap-2 sm:gap-3">
            <x-admin.button variant="outline" @click="openReport()" x-ref="reportTrigger"><x-admin.icon name="clipboard" class="size-4" /> View Usage Report</x-admin.button>
            <x-admin.button @click="openUpload()"><x-admin.icon name="upload" class="size-4" /> Upload Media</x-admin.button>
        </div>
    </header>

    <p x-show="notice" x-text="notice" role="status" class="mb-2 rounded-lg bg-admin-mint p-2 text-sm text-admin-deep" x-cloak></p>

    <div class="media-workspace" :data-details="selectedId !== null">
        <x-admin.card class="media-gallery" aria-label="Media collection">
            <nav class="media-categories" aria-label="Media categories">
                @foreach (['all' => ['All Media', 'image'], 'images' => ['Images', 'image'], 'used' => ['In Use', 'link'], 'unused' => ['Unused', 'eye'], 'bundled' => ['Bundled', 'layers'], 'uploaded' => ['Uploaded', 'upload']] as $key => [$label, $icon])
                    <button type="button" @click="category('{{ $key }}')" :aria-pressed="String(filters.category === '{{ $key }}')">
                        <x-admin.icon :name="$icon" class="size-4 shrink-0" /> {{ $label }} <span x-text="'(' + (counts.{{ $key }} ?? '…') + ')'"></span>
                    </button>
                @endforeach
            </nav>

            <div class="media-controls">
                <label class="media-search"><span class="sr-only">Search media</span>
                    <x-admin.icon name="search" class="size-4 shrink-0 text-admin-muted" />
                    <input type="search" maxlength="100" x-ref="search" x-model="filters.query" @input.debounce.300ms="refine()" placeholder="Search names or alt text…">
                </label>
                <label><span class="sr-only">File type</span><select x-model="filters.type" @change="refine()">
                    <option value="">All Types</option><option value="image/jpeg">JPEG</option><option value="image/png">PNG</option><option value="image/webp">WebP</option>
                </select></label>
                <label><span class="sr-only">Usage status</span><select x-model="filters.usage" @change="refine()">
                    <option value="">All Usage</option>
                    @foreach ($states as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select></label>
                <label><span class="sr-only">Asset source</span><select x-model="filters.source" @change="refine()">
                    <option value="">All Sources</option><option value="bundled">Bundled</option><option value="uploaded">Uploaded</option>
                </select></label>
                <label><span class="sr-only">Sort assets</span><select x-model="filters.sort" @change="refine()">
                    <option value="newest">Newest First</option><option value="oldest">Oldest First</option><option value="name">Filename</option><option value="size">File Size</option>
                </select></label>
                <div class="media-view-switch" aria-label="Gallery view">
                    <button type="button" title="Grid view" aria-label="Grid view" :aria-pressed="String(view === 'grid')" @click="view = 'grid'"><x-admin.icon name="grid" class="size-4" /></button>
                    <button type="button" title="List view" aria-label="List view" :aria-pressed="String(view === 'list')" @click="view = 'list'"><x-admin.icon name="menu" class="size-4" /></button>
                </div>
                <details class="media-more-filters">
                    <summary class="min-h-9 cursor-pointer rounded-md px-2 py-2 text-xs font-semibold text-admin-forest">Upload date</summary>
                    <label class="media-date-filter"><span>Uploaded on</span><input type="date" x-model="filters.uploaded_on" @change="refine()"></label>
                </details>
                <button class="min-h-9 text-left text-xs font-bold text-admin-forest underline" x-show="filters.query || filters.type || filters.usage || filters.source || filters.uploaded_on || filters.category !== 'all' || filters.sort !== 'newest'" @click="clearFilters()" type="button" x-cloak>Clear filters</button>
            </div>

            <div class="p-3" :aria-busy="loading.toString()">
                <p x-show="loading && !loaded" role="status" class="p-6 text-sm text-admin-muted">Loading media…</p>
                <div x-show="catalogError" role="alert" class="rounded-lg bg-red-50 p-4 text-sm text-red-800" x-cloak>
                    <span x-text="catalogError"></span> <button type="button" class="font-bold underline" @click="load()">Retry</button>
                </div>
                <p x-show="loaded && !assets.length && !catalogError" class="p-6 text-sm text-admin-muted" x-cloak>No images match these filters.</p>
                <ul class="media-items" :data-view="view" x-show="assets.length && !catalogError" x-cloak>
                    <template x-for="asset in assets" :key="asset.id">
                        <li class="min-w-0">
                            <button type="button" class="media-tile" @click="openDetails(asset, $el)" :aria-pressed="String(selectedId === asset.id)">
                                <span class="media-tile-image">
                                    <img :hidden="!asset.thumbnail" :src="asset.thumbnail" alt="" loading="lazy" decoding="async" x-on:error="$el.hidden = true; $el.nextElementSibling.hidden = false">
                                    <span class="text-[.7rem] text-admin-muted" :hidden="Boolean(asset.thumbnail)">Preview unavailable</span>
                                    <span class="media-selected" x-show="selectedId === asset.id"><x-admin.icon name="check" class="size-3.5" /></span>
                                </span>
                                <span class="media-tile-caption">
                                    <span class="media-filename" x-text="asset.name"></span>
                                    <span class="media-file-metadata" x-text="format(asset) + ' · ' + sizeLabel(asset.bytes) + (asset.width && asset.height ? ' · ' + dimensions(asset) : '')"></span>
                                </span>
                                <span class="media-tile-status">
                                    <span class="media-status" :data-status="asset.status" x-text="asset.statusLabel"></span>
                                    <span class="text-[.65rem] text-admin-muted" x-text="asset.source"></span>
                                </span>
                            </button>
                        </li>
                    </template>
                </ul>
            </div>

            <footer class="media-pagination" x-show="loaded && !catalogError" x-cloak aria-label="Media pagination">
                <p class="text-sm text-admin-muted" x-text="pagination.total ? 'Showing ' + pagination.from + '–' + pagination.to + ' of ' + pagination.total + ' assets' : '0 matching assets'"></p>
                <div class="flex flex-wrap items-center gap-1.5">
                    <label><span class="sr-only">Assets per page</span><select x-model.number="filters.size" @change="refine()">
                        <option value="12">12 per page</option><option value="24">24 per page</option><option value="48">48 per page</option>
                    </select></label>
                    <button type="button" @click="filters.page--; load()" :disabled="filters.page <= 1 || loading" aria-label="Previous page"><x-admin.icon name="chevron-right" class="size-4 rotate-180" /></button>
                    <span aria-current="page" class="px-1 text-xs whitespace-nowrap" x-text="filters.page + ' / ' + pagination.last_page"></span>
                    <button type="button" @click="filters.page++; load()" :disabled="filters.page >= pagination.last_page || loading" aria-label="Next page"><x-admin.icon name="chevron-right" class="size-4" /></button>
                </div>
            </footer>
        </x-admin.card>

        @include('admin.media.details')
    </div>

    @include('admin.media.dialogs')
</div>
@endsection
