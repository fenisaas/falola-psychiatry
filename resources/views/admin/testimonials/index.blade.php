@extends('admin.layout')

@section('title', 'Testimonials Management')

@section('content')
<div class="homepage-editor testimonial-editor" x-data="testimonialsEditor" data-state="{{ json_encode($state, JSON_THROW_ON_ERROR) }}">
    <div class="homepage-toolbar">
        <div class="min-w-0">
            <h1 class="font-serif text-[1.9rem] leading-tight tracking-[-.025em] text-admin-deep sm:text-[2rem]">Testimonials Management</h1>
            <p class="mt-0.5 text-sm leading-5 text-admin-muted">Manage patient testimonials shown on the homepage.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-admin.button variant="outline" :href="route('home').'#homepage-testimonials'" target="_blank" rel="noopener noreferrer" class="homepage-action-button max-sm:px-2 max-sm:text-xs">
                View Live Homepage <x-admin.icon name="external" class="size-4" />
            </x-admin.button>
            <x-admin.button @click="addEntry()" x-bind:disabled="saving" class="homepage-action-button max-sm:px-2 max-sm:text-xs">
                Add Testimonial <x-admin.icon name="plus" class="size-4" />
            </x-admin.button>
        </div>
    </div>

    <div x-show="message" x-ref="feedback" x-text="message" tabindex="-1" role="status" :data-tone="messageTone" class="homepage-feedback" x-cloak></div>

    <div class="homepage-surface-tabs" aria-label="Testimonials workspace controls">
        <button type="button" :aria-pressed="String(tab === 'edit')" @click="tab = 'edit'">Content editor</button>
        <button type="button" :aria-pressed="String(tab === 'preview')" @click="openPreview()">Homepage preview</button>
    </div>

    <div class="homepage-workspaces" :data-tab="tab" data-preview="true">
        <x-admin.card class="homepage-sections-panel testimonial-collection" aria-labelledby="testimonials-collection-heading">
            <div class="grid shrink-0 gap-3 border-b border-admin-line pb-3">
                <h2 id="testimonials-collection-heading" class="font-serif text-[1.35rem] tracking-tight text-admin-deep">Testimonials (<span x-text="form.items?.length ?? 0">{{ count($state['content']['items']) }}</span>)</h2>
                @include('admin.testimonials.filters')
            </div>

            <nav class="homepage-panel-scroll mt-2 grid content-start gap-1" aria-label="Testimonials collection">
                <template x-for="item in filtered()" :key="item.id">
                    <div class="testimonial-row" :data-selected="String(selected === item.id)"
                        @dragover.prevent @drop.prevent="dropAt($event, item.id)">
                        <span class="cursor-grab px-1 text-admin-muted active:cursor-grabbing" title="Drag to reorder"
                            :draggable="String(!query.trim() && !filter && !saving)"
                            @dragstart="startDrag($event, item.id)" @dragend="dragged = null" aria-hidden="true">⠿</span>
                        <button type="button" @click="selectEntry(item.id)" :aria-current="selected === item.id ? 'true' : null"
                            class="flex min-h-11 min-w-0 flex-1 cursor-pointer items-center gap-2 py-1.5 pr-1.5 text-left">
                            <span class="grid size-7 shrink-0 place-items-center rounded-md border border-admin-line bg-white text-xs font-bold" x-text="entryIndex(item.id) + 1"></span>
                            <span class="min-w-0 flex-1">
                                <span x-text="item.quote || 'Untitled draft'" class="block truncate text-xs font-bold text-admin-ink"></span>
                                <span x-text="item.name || 'Anonymous'" class="block truncate text-xs text-admin-muted"></span>
                            </span>
                            <span class="testimonial-status" :data-status="entryStatus(item.id)" x-text="entryStatus(item.id)"></span>
                        </button>
                    </div>
                </template>
                <p x-show="!filtered().length" class="p-2 text-sm text-admin-muted" x-cloak>No testimonials match your search and filter.</p>
            </nav>
        </x-admin.card>

        <x-admin.card class="homepage-content-panel testimonial-content" aria-label="Testimonial editor">
            <div class="homepage-section-select">
                @include('admin.testimonials.filters')
                <label for="testimonial-selection" class="text-xs font-bold">Testimonial</label>
                <select id="testimonial-selection" :value="selected" @change="selectEntry($event.target.value); $event.target.value = selected" class="homepage-control">
                    <option value="" disabled>Choose a testimonial</option>
                    <template x-for="item in filtered()" :key="item.id">
                        <option :value="item.id" :selected="selected === item.id" x-text="(entryIndex(item.id) + 1) + '. ' + (item.name || 'Anonymous') + ' · ' + (item.quote || 'Untitled draft').slice(0, 45)"></option>
                    </template>
                </select>
            </div>

            <nav class="individual-editor-tabs testimonial-tabs" aria-label="Testimonial editor panels">
                @foreach (['content' => ['Content', 'pencil'], 'display' => ['Display & Settings', 'settings'], 'history' => ['Revision History', 'history']] as $id => [$label, $icon])
                    <button type="button" :aria-pressed="String(workspace === '{{ $id }}')" aria-controls="testimonial-{{ $id }}" @click="setWorkspace('{{ $id }}')">
                        <x-admin.icon :name="$icon" class="size-4 shrink-0" /> {{ $label }}
                    </button>
                @endforeach
            </nav>

            <div x-ref="contentScroller" class="homepage-panel-scroll grow" tabindex="0" role="region" aria-label="Testimonial fields">
                <template x-if="current">
                    <fieldset :disabled="saving" class="grid min-w-0 gap-3">
                        <div id="testimonial-content" x-show="workspace === 'content'" class="grid gap-3">
                            <section class="individual-editor-section">
                                <h2 class="individual-editor-heading" x-text="metadata[selected] ? 'Edit Testimonial' : 'New Testimonial'"></h2>
                                <label class="grid gap-1 text-sm font-bold">Testimonial Quote
                                    <textarea x-model="current.quote" :aria-invalid="Boolean(fieldError('quote'))" rows="6" maxlength="4000" class="homepage-control" required></textarea>
                                    <span class="text-xs text-red-800" x-text="fieldError('quote')"></span>
                                </label>
                                <div class="homepage-field-pair">
                                    <label class="grid gap-1 text-sm font-bold">Reviewer Name or Initials
                                        <input x-model="current.name" :aria-invalid="Boolean(fieldError('name'))" maxlength="100" class="homepage-control">
                                        <span class="text-xs font-normal text-admin-muted">Leave blank for anonymous attribution.</span>
                                        <span class="text-xs text-red-800" x-text="fieldError('name')"></span>
                                    </label>
                                    <label class="grid gap-1 text-sm font-bold">Rating (Optional)
                                        <select x-model.number="current.rating" class="homepage-control">
                                            <option value="">No rating supplied</option>
                                            @foreach (range(1, 5) as $rating)
                                                <option value="{{ $rating }}">{{ $rating }} out of 5</option>
                                            @endforeach
                                        </select>
                                        <span class="text-xs font-normal text-admin-muted">Enter a rating only if supplied.</span>
                                    </label>
                                </div>
                                <label class="grid gap-1 text-sm font-bold">Public Source Attribution (Optional)
                                    <input x-model="current.source" maxlength="140" class="homepage-control">
                                    <span class="text-xs text-red-800" x-text="fieldError('source')"></span>
                                </label>
                                <p x-show="metadata[selected]?.date" class="text-xs text-admin-muted">Existing display date <span x-text="metadata[selected]?.date"></span></p>
                            </section>
                            <section class="individual-editor-section">
                                <h2 class="individual-editor-heading">Publication Authorization</h2>
                                <p class="text-xs leading-5 text-admin-muted">Record confirmation after the practice has obtained the appropriate authorization for this exact supplied quote and attribution. Keep supporting records in the practice’s approved system.</p>
                                <p class="text-xs font-semibold text-admin-forest" x-text="authorizationMessage"></p>
                                <label class="flex items-start gap-2 text-sm font-semibold">
                                    <input type="checkbox" x-model="current.confirm" class="mt-1">
                                    I confirm the practice has appropriate authorization to publish this entry.
                                </label>
                                <p class="text-xs text-red-800" x-text="fieldError('confirm')"></p>
                            </section>
                        </div>

                        <div id="testimonial-display" x-show="workspace === 'display'" class="grid gap-3">
                            <section class="individual-editor-section">
                                <h2 class="individual-editor-heading">Display Settings</h2>
                                <p class="text-sm text-admin-muted">Live status <strong x-text="entryStatus(selected)"></strong></p>
                                <label class="flex items-start gap-2 text-sm font-bold">
                                    <input type="checkbox" x-model="current.visible" class="mt-1">
                                    Include this testimonial on the homepage
                                </label>
                                <p class="text-xs leading-5 text-admin-muted">Visibility changes take effect when an Owner publishes. Turning it off withdraws a published testimonial.</p>
                                <div class="grid gap-2 border-t border-admin-line pt-3">
                                    <h3 class="text-sm font-bold">Display Order</h3>
                                    <p class="text-sm text-admin-muted">Position <strong x-text="entryIndex(selected) + 1"></strong> of <span x-text="form.items.length"></span></p>
                                    <div class="flex flex-wrap gap-2">
                                        <x-admin.button variant="outline" @click="move(selected, -1)" x-bind:disabled="entryIndex(selected) === 0">Move up</x-admin.button>
                                        <x-admin.button variant="outline" @click="move(selected, 1)" x-bind:disabled="entryIndex(selected) === form.items.length - 1">Move down</x-admin.button>
                                    </div>
                                </div>
                            </section>
                        </div>
                    </fieldset>
                </template>

                <p x-show="!current && workspace !== 'history'" class="p-3 text-sm text-admin-muted" x-cloak>Choose a testimonial or add a new draft.</p>
                @include('admin.testimonials.history')
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2 border-t border-admin-line pt-2.5">
                <x-admin.button variant="outline" @click="mutate('draft')" x-bind:disabled="saving || !dirty" class="min-h-10 flex-1 whitespace-nowrap max-sm:px-2 max-sm:text-xs">Save Draft</x-admin.button>
                @can('publish-website-content')
                    <x-admin.modal id="publish-testimonials" title="Publish testimonial collection changes?">
                        <x-slot:trigger>
                            <x-admin.button @click="$refs.modal.showModal()" x-bind:disabled="saving || (!dirty && status === 'published')" class="min-h-10 whitespace-nowrap max-sm:px-2 max-sm:text-xs">Publish Changes</x-admin.button>
                        </x-slot:trigger>
                        <p class="text-sm leading-6 text-admin-muted">Review this collection’s quotes, visibility and display order before publishing. All changes in this collection will go live together.</p>
                        <div class="mt-4 flex flex-wrap justify-end gap-2">
                            <x-admin.button variant="outline" @click="$refs.modal.close()" autofocus>Cancel</x-admin.button>
                            <x-admin.button @click="$refs.modal.close(); mutate('publish')">Publish Testimonials</x-admin.button>
                        </div>
                    </x-admin.modal>
                @endcan
            </div>
        </x-admin.card>

        <x-admin.card class="homepage-preview-panel" aria-labelledby="testimonials-live-preview">
            <div class="homepage-preview-toolbar">
                <h2 id="testimonials-live-preview" class="font-serif text-xl font-normal text-admin-deep">Homepage Preview</h2>
                <div class="homepage-device-tabs" aria-label="Preview device">
                    <button type="button" aria-label="Desktop" title="Desktop" :aria-pressed="String(viewport === 'desktop')" @click="changeViewport('desktop')"><x-admin.icon name="monitor" class="size-4" /></button>
                    <button type="button" aria-label="Tablet" title="Tablet" :aria-pressed="String(viewport === 'tablet')" @click="changeViewport('tablet')"><x-admin.icon name="tablet" class="size-4" /></button>
                    <button type="button" aria-label="Mobile" title="Mobile" :aria-pressed="String(viewport === 'mobile')" @click="changeViewport('mobile')"><x-admin.icon name="mobile" class="size-4" /></button>
                </div>
            </div>
            <div class="homepage-preview-frame" x-ref="previewViewport">
                <x-admin.loading label="Rendering preview" x-show="previewLoading" class="homepage-preview-loading" x-cloak />
                <div x-show="previewError" x-cloak class="absolute inset-0 z-10 grid place-items-center bg-admin-workspace p-4 text-center text-sm text-admin-muted" role="status">Preview could not be loaded. Use Refresh to try again.</div>
                <iframe x-ref="previewFrame" :src="previewUrl || null" title="Private homepage testimonials preview" sandbox="allow-same-origin" referrerpolicy="no-referrer" @load="previewLoaded()"></iframe>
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
</div>
@endsection
