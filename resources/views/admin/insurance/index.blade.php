@extends('admin.layout')

@section('title', 'Accepted Insurance Management')

@section('content')
<div class="homepage-editor testimonial-editor insurance-editor" x-data="insuranceEditor" data-state="{{ json_encode($state, JSON_THROW_ON_ERROR) }}" @cms-media-picked="chooseImage($event.detail)">
    <div class="homepage-toolbar">
        <div class="min-w-0">
            <h1 class="font-serif text-[1.9rem] leading-tight tracking-[-.025em] text-admin-deep sm:text-[2rem]">Accepted Insurance Management</h1>
            <p class="mt-0.5 text-sm leading-5 text-admin-muted">Manage insurance providers displayed on the website.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-admin.button variant="outline" :href="route('home').'#homepage-insurance'" target="_blank" rel="noopener noreferrer" class="homepage-action-button max-sm:px-2 max-sm:text-xs">
                View Live Accepted Insurance <x-admin.icon name="external" class="size-4" />
            </x-admin.button>
            <x-admin.button @click="addEntry()" x-bind:disabled="saving" class="homepage-action-button max-sm:px-2 max-sm:text-xs">
                Add Insurance Provider <x-admin.icon name="plus" class="size-4" />
            </x-admin.button>
        </div>
    </div>

    <div x-show="message" x-ref="feedback" x-text="message" tabindex="-1" role="status" :data-tone="messageTone" class="homepage-feedback" x-cloak></div>

    <div class="homepage-surface-tabs" aria-label="Insurance workspace controls">
        <button type="button" :aria-pressed="String(tab === 'edit')" @click="tab = 'edit'">Content editor</button>
        <button type="button" :aria-pressed="String(tab === 'preview')" @click="openPreview()">Website preview</button>
    </div>

    <div class="homepage-workspaces" :data-tab="tab" data-preview="true">
        <x-admin.card class="homepage-sections-panel testimonial-collection" aria-labelledby="insurance-collection-heading">
            <div class="grid shrink-0 gap-3 border-b border-admin-line pb-3">
                <h2 id="insurance-collection-heading" class="font-serif text-[1.35rem] tracking-tight text-admin-deep">Insurance Providers (<span x-text="form.items?.length ?? 0">{{ count($state['content']['items']) }}</span>)</h2>
                @include('admin.insurance.filters')
            </div>

            <nav class="homepage-panel-scroll mt-2 grid content-start gap-1" aria-label="Insurance provider collection">
                <template x-for="item in filtered()" :key="item.id">
                    <div class="testimonial-row" :data-selected="String(selected === item.id)"
                        @dragover.prevent @drop.prevent="dropAt($event, item.id)">
                        <span class="cursor-grab px-1 text-admin-muted active:cursor-grabbing" title="Drag to reorder"
                            :draggable="String(!query.trim() && !filter && !verificationFilter && !saving)"
                            @dragstart="startDrag($event, item.id)" @dragend="dragged = null" aria-hidden="true">⠿</span>
                        <button type="button" @click="selectEntry(item.id)" :aria-current="selected === item.id ? 'true' : null"
                            class="flex min-h-11 min-w-0 flex-1 cursor-pointer items-center gap-2 py-1.5 pr-1.5 text-left">
                            <span class="grid size-7 shrink-0 place-items-center rounded-md border border-admin-line bg-white text-xs font-bold" x-text="entryIndex(item.id) + 1"></span>
                            <span class="insurance-mini-logo">
                                <img x-show="item.media_id" :src="media[item.media_id]?.url ?? metadata[item.id]?.image?.url" alt="" class="size-full object-contain">
                                @foreach ($badges as $badge)
                                    <span data-badge="{{ $badge }}" x-show="item.use_badge && metadata[item.id]?.badge === $el.dataset.badge">
                                        <x-site.insurance-logo :name="$badge" :badge="$badge" />
                                    </span>
                                @endforeach
                            </span>
                            <span x-text="item.display_name || item.name || 'Untitled provider'" class="min-w-0 flex-1 text-xs font-bold leading-tight wrap-break-word text-admin-ink"></span>
                            <span class="testimonial-status" :data-status="entryStatus(item.id)" x-text="entryStatus(item.id)"></span>
                        </button>
                    </div>
                </template>
                <p x-show="!filtered().length" class="p-2 text-sm text-admin-muted" x-cloak>No insurance providers match your search and filter.</p>
            </nav>
        </x-admin.card>

        <x-admin.card class="homepage-content-panel testimonial-content" aria-label="Insurance provider editor">
            <div class="homepage-section-select">
                @include('admin.insurance.filters')
                <label for="insurance-selection" class="text-xs font-bold">Insurance provider</label>
                <select id="insurance-selection" :value="selected" @change="selectEntry($event.target.value);  $event.target.value = selected" class="homepage-control">
                    <option value="" disabled>Choose a provider</option>
                    <template x-for="item in filtered()" :key="item.id">
                        <option :value="item.id" :selected="selected === item.id" x-text="(entryIndex(item.id) + 1) + '. ' + (item.name || 'Anonymous') + ' · ' + entryStatus(item.id)"></option>
                    </template>
                </select>
            </div>

            <nav class="individual-editor-tabs testimonial-tabs" aria-label="Insurance provider editor panels">
                @foreach (['content' => ['Content', 'pencil'], 'display' => ['Display & Settings', 'settings'], 'verification' => ['Verification & Notes', 'shield'], 'history' => ['Revision History', 'history']] as $id => [$label, $icon])
                    <button type="button" :aria-pressed="String(workspace === '{{ $id }}')" aria-controls="insurance-{{ $id }}" @click="setWorkspace('{{ $id }}')">
                        <x-admin.icon :name="$icon" class="size-4 shrink-0" /> {{ $label }}
                    </button>
                @endforeach
            </nav>

            <div x-ref="contentScroller" class="homepage-panel-scroll grow" tabindex="0" role="region" aria-label="Insurance provider fields">
                <template x-if="current">
                    <fieldset :disabled="saving" class="grid min-w-0 gap-3">
                        @include('admin.insurance.fields')
                    </fieldset>
                </template>

                <p x-show="!current && workspace !== 'history'" class="p-3 text-sm text-admin-muted" x-cloak>Choose a provider or add a new draft.</p>
                @include('admin.testimonials.history', ['historyRegionId' => 'insurance-history'])
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2 border-t border-admin-line pt-2.5">
                <x-admin.button variant="outline" @click="mutate('draft')" x-bind:disabled="saving || !dirty" class="min-h-10 flex-1 whitespace-nowrap max-sm:px-2 max-sm:text-xs">Save Draft</x-admin.button>
                @can('publish-website-content')
                    <x-admin.modal id="publish-insurance" title="Publish insurance collection changes?">
                        <x-slot:trigger>
                            <x-admin.button @click="$refs.modal.showModal()" x-bind:disabled="saving || (!dirty && status === 'published')" class="min-h-10 whitespace-nowrap max-sm:px-2 max-sm:text-xs">Publish Changes</x-admin.button>
                        </x-slot:trigger>
                        <p class="text-sm leading-6 text-admin-muted">Review the provider names, participation confirmations, visibility and display order. All changes in this collection will go live together.</p>
                        <div class="mt-4 flex flex-wrap justify-end gap-2">
                            <x-admin.button variant="outline" @click="$refs.modal.close()" autofocus>Cancel</x-admin.button>
                            <x-admin.button @click="$refs.modal.close(); mutate('publish')">Publish Insurance Changes</x-admin.button>
                        </div>
                    </x-admin.modal>
                @endcan
            </div>
        </x-admin.card>

        <x-admin.card class="homepage-preview-panel" aria-labelledby="insurance-preview-heading">
            <div class="homepage-preview-toolbar">
                <h2 id="insurance-preview-heading" class="font-serif text-xl font-normal text-admin-deep">Website Preview</h2>
                <div class="homepage-device-tabs" aria-label="Preview device">
                    <button type="button" aria-label="Desktop" title="Desktop" :aria-pressed="String(viewport === 'desktop')" @click="changeViewport('desktop')"><x-admin.icon name="monitor" class="size-4" /></button>
                    <button type="button" aria-label="Tablet" title="Tablet" :aria-pressed="String(viewport === 'tablet')" @click="changeViewport('tablet')"><x-admin.icon name="tablet" class="size-4" /></button>
                    <button type="button" aria-label="Mobile" title="Mobile" :aria-pressed="String(viewport === 'mobile')" @click="changeViewport('mobile')"><x-admin.icon name="mobile" class="size-4" /></button>
                </div>
            </div>
            <div class="homepage-preview-frame" x-ref="previewViewport">
                <x-admin.loading label="Rendering preview" x-show="previewLoading" class="homepage-preview-loading" x-cloak />
                <div x-show="previewError" x-cloak class="absolute inset-0 z-10 grid place-items-center bg-admin-workspace p-4 text-center text-sm text-admin-muted" role="status">Preview could not be loaded. Use Refresh to try again.</div>
                <iframe x-ref="previewFrame" :src="previewUrl || null" title="Private insurance provider preview" sandbox="allow-same-origin" referrerpolicy="no-referrer" @load="previewLoaded()"></iframe>
            </div>
            <div class="homepage-preview-footer">
                <p x-text="previewSource" class="text-xs text-admin-muted" aria-live="polite"></p>
                <div class="flex flex-wrap gap-1">
                    <button type="button" :aria-pressed="String(!publishedOnly && !historyPreview)" @click="showPreview(false)" class="homepage-preview-action">Selected</button>
                    <button type="button" :aria-pressed="String(publishedOnly)" @click="showPreview(true)" class="homepage-preview-action">Published collection</button>
                    <button type="button" @click="refreshPreview()" :disabled="previewLoading" class="homepage-preview-action">Refresh</button>
                </div>
            </div>
        </x-admin.card>
    </div>
    <x-admin.media-picker :catalog-url="route('admin.insurance.media.index', absolute: false)" :upload-url="route('admin.insurance.media.store', absolute: false)" />
</div>
@endsection
