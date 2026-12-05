@extends('admin.layout')

@section('title', $pageTitle)

@php
    $integration = $editor === 'appointment-integration';
    $contactEditor = $editor === 'contact-information';
    $workspace = match ($editor) {
        'appointment-integration' => 'appointmentIntegrationEditor',
        'contact-information' => 'contactInformationEditor',
        default => 'websiteSettingsEditor',
    };
@endphp

@section('content')
<div class="homepage-editor website-settings-editor" x-data="{{ $workspace }}" data-state="{{ json_encode($editorState, JSON_THROW_ON_ERROR) }}" @cms-media-picked="chooseImage($event.detail)">
    <div class="homepage-toolbar">
        <div>
            <h1 @class(['font-serif text-[1.9rem] leading-tight tracking-[-.025em] text-admin-deep sm:text-[2.15rem]', 'max-[360px]:text-[1.6rem]' => $contactEditor])>{{ $pageTitle }}</h1>
            <p @class(['mt-0.5 text-sm leading-5 text-admin-muted', 'max-[360px]:sr-only' => $contactEditor])>{{ $editorSummary }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
            <span class="homepage-publication-status" :data-draft="String(dirty || status === 'draft')" aria-live="polite" x-text="statusLabel"></span>
            <x-admin.button variant="outline" :href="route($publicRoute)" target="_blank" rel="noopener noreferrer" class="homepage-action-button max-sm:px-2 max-sm:text-xs">
                {{ $integration ? 'View Live Appointments' : ($contactEditor ? 'View Contact Page' : 'View Live Website') }} <x-admin.icon name="external" class="size-4" />
            </x-admin.button>
            <x-admin.button variant="outline" @click="mutate('draft')" x-bind:disabled="saving || !dirty" class="homepage-action-button homepage-save max-sm:px-2 max-sm:text-xs">Save Draft</x-admin.button>
            @can('publish-website-content')
                <x-admin.modal :id="'publish-'.$editor" :title="'Publish '.strtolower($pageTitle).'?'">
                    <x-slot:trigger>
                        <x-admin.button @click="$refs.modal.showModal()" x-bind:disabled="saving || !pendingSections().length" class="homepage-action-button max-sm:px-2 max-sm:text-xs" aria-haspopup="dialog" aria-controls="publish-{{ $editor }}" :aria-label="$contactEditor ? 'Review Publication' : null">
                            <x-admin.icon name="rocket" class="size-4" /> @if ($contactEditor)
                                <span class="max-[360px]:hidden">Review Publication</span><span class="min-[361px]:hidden">Review</span>
                            @else
                                Publish Changes
                            @endif
                        </x-admin.button>
                    </x-slot:trigger>
                    @if ($contactEditor)
                        <p class="text-sm leading-6 text-admin-muted">Review changes to the Contact page, homepage office section, shared navigation and footer, and appointment and portal assistance.</p>
                        <p x-show="sectionPending('contact') || sectionPending('location')" class="mt-2 text-sm font-semibold text-amber-900">Check changes to the primary telephone and office address before publication.</p>
                    @else
                    <p class="text-sm leading-6 text-admin-muted">{{ $integration ? 'Confirm the settings for the Appointments page, external scheduler fallback, and patient portal access in the header and Patient Information page.' : 'This publishes one settings revision. Review the sections that will change on the public website.' }}</p>
                    @endif
                    <ul class="mt-3 list-disc space-y-1 pl-5 text-sm font-semibold">
                        <template x-for="key in pendingSections()" :key="key"><li><span x-text="sectionLabels[key]"></span>@if ($integration)<div x-text="publicationValues(key)" class="break-all text-xs font-normal text-admin-muted"></div>@elseif ($contactEditor)<div x-text="publicationValues(key)" class="break-words text-xs font-normal text-admin-muted"></div>@endif</li></template>
                    </ul>
                    <div class="mt-4 flex flex-wrap justify-end gap-2">
                        <x-admin.button variant="outline" @click="$refs.modal.close()" autofocus>Cancel</x-admin.button>
                            <x-admin.button @click="$refs.modal.close(); mutate('publish')">Publish {{ $pageTitle }}</x-admin.button>
                    </div>
                </x-admin.modal>
            @endcan
            <x-admin.dropdown  :label="$pageTitle.' actions'">
                <x-slot:trigger class="homepage-action-button border border-admin-line bg-white px-2 hover:bg-admin-mint"><x-admin.icon name="ellipsis" /></x-slot:trigger>
                <a href="{{ route($editorRoute.'.history') }}" class="flex min-h-10 items-center gap-2 rounded-lg px-2 hover:bg-admin-mint"><x-admin.icon name="history" class="size-4" /> Revision History</a>
                <button type="button" @click="discardChanges(); $el.closest('details').open = false" :disabled="!dirty || saving" class="flex min-h-10 w-full items-center gap-2 rounded-lg px-2 text-left text-sm hover:bg-admin-mint disabled:opacity-55"><x-admin.icon name="history" class="size-4" /> Discard Unsaved Changes</button>
            </x-admin.dropdown>
        </div>
    </div>

    <p x-show="message" x-text="message" x-ref="feedback" tabindex="-1" role="status" :data-tone="messageTone" class="homepage-feedback" x-cloak></p>

    <div class="homepage-surface-tabs" aria-label="Settings workspace controls">
        <button type="button" :aria-pressed="String(tab === 'edit')" @click="tab = 'edit'">Settings editor</button>
        <button type="button" :aria-pressed="String(tab === 'preview')" @click="openPreview()">Website preview</button>
    </div>

    <div class="homepage-workspaces" :data-tab="tab" :data-preview="previewVisible.toString()">
        <x-admin.card class="homepage-sections-panel" aria-labelledby="website-settings-sections">
            <h2 id="website-settings-sections" class="font-serif text-xl text-admin-deep">Settings</h2>
            <nav class="homepage-panel-scroll mt-3 grid content-start gap-1" aria-label="{{ $pageTitle }} sections">
                @foreach ($sections as $key => [$label, $icon])
                    <button type="button" @click="selectSection('{{ $key }}')" :aria-current="section === '{{ $key }}' ? 'true' : null" class="homepage-section-link">
                        <x-admin.icon :name="$icon" class="size-5 shrink-0 text-admin-forest" />
                        <span class="flex-1">{{ $label }}</span>
                        <span x-show="sectionDirty('{{ $key }}')" class="size-2 rounded-full bg-amber-600" title="Unsaved changes" x-cloak><span class="sr-only">Unsaved changes</span></span>
                        <span x-show="!sectionDirty('{{ $key }}') && sectionPending('{{ $key }}', saved)" class="size-2 rounded-full bg-admin-forest" title="Saved draft changes" x-cloak><span class="sr-only">Saved draft changes</span></span>
                    </button>
                @endforeach
                <a href="{{ route($editorRoute.'.history') }}" class="homepage-section-link mt-2 border-t border-admin-line"><x-admin.icon name="history" class="size-5 text-admin-forest" /> Revision History</a>
            </nav>
        </x-admin.card>

        <x-admin.card class="homepage-content-panel" aria-label="{{ $pageTitle }} editor">
            <div class="homepage-section-select">
                <label for="website-settings-section" class="text-xs font-bold">Settings section</label>
                <select id="website-settings-section" :value="section" @change="selectSection($el.value); $el.value = section" class="homepage-control">
                    @foreach ($sections as $key => [$label])
                        <option value="{{ $key }}" :selected="section === '{{ $key }}'">{{ $label }}</option>
                    @endforeach
                </select>
                <p x-show="pendingSections().length" x-text="pendingSections().length + (pendingSections().length === 1 ? ' section awaiting publication' : ' sections awaiting publication')" class="text-xs text-admin-muted" x-cloak></p>
            </div>
            <div x-ref="contentScroller" class="homepage-panel-scroll" tabindex="0" role="region" aria-label="Settings fields">
                <fieldset :disabled="saving" class="min-w-0">
                    @include('admin.'.$editor.'.fields')
                </fieldset>
            </div>
        </x-admin.card>

        <x-admin.card :class="$contactEditor ? 'homepage-preview-panel grid-rows-[auto_auto_minmax(0,1fr)_auto]' : 'homepage-preview-panel'" aria-labelledby="website-settings-preview">
            <div class="homepage-preview-toolbar">
                <h2 id="website-settings-preview" class="font-serif text-xl text-admin-deep {{ $contactEditor ? 'max-[360px]:text-lg' : '' }}">Website Preview</h2>
                <div class="homepage-device-tabs {{ $contactEditor ? 'max-[360px]:[&_button]:px-1.5' : '' }}" aria-label="Preview device">
                    @foreach (['desktop' => 'monitor', 'tablet' => 'tablet', 'mobile' => 'mobile'] as $device => $icon)
                        <button type="button" aria-label="{{ ucfirst($device) }}" title="{{ ucfirst($device) }}" :aria-pressed="String(viewport === '{{ $device }}')" @click="changeViewport('{{ $device }}')"><x-admin.icon :name="$icon" class="size-4" /></button>
                    @endforeach
                </div>
            </div>
            @if ($contactEditor)
                <div class="mb-2 grid gap-1 max-[360px]:mb-0">
                    <label for="contact-preview-target" class="text-xs font-bold text-admin-muted max-[360px]:sr-only">Preview location</label>
                    <select id="contact-preview-target" class="homepage-control" :value="activePreviewTarget()" @change="choosePreview($el.value)">
                        @foreach (\App\Support\ContactInformationContent::PREVIEWS as $target => $label)
                            <option value="{{ $target }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="homepage-preview-frame" x-ref="previewViewport">
                <x-admin.loading label="Rendering preview" x-show="previewLoading" class="homepage-preview-loading" x-cloak />
                <div x-show="previewError" x-cloak class="absolute inset-0 z-10 grid place-items-center bg-admin-workspace p-4 text-center text-sm text-admin-muted" role="status">
                    <div><p x-text="previewError"></p><button type="button" @click="refreshPreview(true)" class="homepage-preview-action">Try Again</button></div>
                </div>
                <iframe x-ref="previewFrame" :src="previewUrl || null" title="Read-only {{ strtolower($pageTitle) }} preview" sandbox="allow-same-origin" referrerpolicy="no-referrer" tabindex="0" @load="previewLoaded()"></iframe>
            </div>

            <div class="homepage-preview-footer">
                <p x-text="previewSource" class="text-xs text-admin-muted" aria-live="polite"></p>
                <div class="flex flex-wrap gap-1">
                    <button type="button" class="homepage-preview-action" :aria-pressed="String(previewMode === 'working')" @click="setPreviewMode('working')" aria-label="Working settings">@if ($contactEditor)<span class="max-[360px]:hidden">Working settings</span><span class="min-[361px]:hidden">Working</span>@else Working settings @endif</button>
                    <button type="button" class="homepage-preview-action" :aria-pressed="String(previewMode === 'published')" @click="setPreviewMode('published')" :disabled="!publishedId" aria-label="Published settings">@if ($contactEditor)<span class="max-[360px]:hidden">Published settings</span><span class="min-[361px]:hidden">Published</span>@else Published settings @endif</button>
                    <button type="button" class="homepage-preview-action" @click="refreshPreview(true)" aria-label="Refresh preview"><x-admin.icon name="refresh" class="size-4" /></button>
                </div>
            </div>
        </x-admin.card>
    </div>

    @unless ($integration || $contactEditor)
        <x-admin.media-picker :catalog-url="route($editorRoute.'.media.index', absolute: false)" :upload-url="route($editorRoute.'.media.store', absolute: false)" />
    @endunless
</div>
@endsection
