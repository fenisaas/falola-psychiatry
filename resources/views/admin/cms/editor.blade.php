@extends('admin.layout')

@section('title', $editor === 'service' ? 'Edit Service · '.$serviceTitle : 'Edit '.$pageTitle)

@php
    $individual = $editor === 'service';
    $practicePage = $editor === 'practice-page';
    $pageName = $editor === 'about' ? 'About Page' : $pageTitle;
    $pageDescription = match ($editor) {
        'homepage' => 'homepage',
        'about' => 'About page',
        'service' => 'service page',
        'services' => 'Services overview',
        default => $pageTitle,
    };
@endphp

@section('content')
<div
    @class(['homepage-editor', 'individual-service-editor' => $individual])
    x-data="{{ $practicePage ? 'practicePageEditor' : $editor.'Editor' }}"
    data-state="{{ json_encode($editorState, JSON_THROW_ON_ERROR) }}"
    @if ($individual) data-workspace="{{ $initialWorkspace }}" @endif
    @cms-media-picked="chooseImage($event.detail)"
>
    <div class="homepage-toolbar">
        <div class="min-w-0">
            <h1 class="font-serif text-[1.9rem] leading-tight tracking-[-.025em] text-admin-deep sm:text-[2rem]">Edit {{ $individual ? 'Service' : $pageTitle }}</h1>
            <p class="mt-0.5 text-sm leading-5 text-admin-muted">
                @if ($individual)
                    <strong class="text-admin-deep">{{ $serviceTitle }}</strong>
                    <span aria-hidden="true"> · </span><span>Revision <span x-text="number">{{ $editorState['number'] }}</span></span>
                @else
                    {{ $editorSummary }}
                @endif
            </p>
        </div>

        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto sm:gap-2.5">
            <span class="homepage-publication-status" :data-draft="(dirty || status === 'draft').toString()" aria-live="polite">
                <span aria-hidden="true" class="size-1.5 rounded-full bg-current"></span>
                <span x-text="statusLabel">{{ $editorState['status'] === 'draft' ? 'Saved draft · awaiting publication' : 'Published' }}</span>
            </span>
            @if ($individual)
                <x-admin.button variant="outline" :href="route($publicRoute, $routeParameters)" target="_blank" rel="noopener noreferrer" class="homepage-action-button max-sm:gap-1 max-sm:px-2 max-sm:text-xs">
                    View Live Page <x-admin.icon name="external" class="size-3.5" />
                </x-admin.button>
            @endif
            <x-admin.button variant="outline" x-ref="previewAction" @click="openPreview()" :class="{ 'min-[1440px]:hidden': $el.closest('.individual-service-editor') && previewVisible }" class="homepage-action-button max-sm:gap-1.5 max-sm:px-2 max-sm:text-xs">
                <x-admin.icon name="eye" class="size-4" /> Preview
            </x-admin.button>
            <x-admin.button variant="outline" @click="mutate('draft')" x-bind:disabled="saving || !dirty" class="homepage-action-button homepage-save max-sm:gap-1.5 max-sm:px-2 max-sm:text-xs">
                <x-admin.icon name="file" class="size-4" /> <span x-text="saving ? 'Saving…' : 'Save Draft'">Save Draft</span>
            </x-admin.button>

            @can('publish-website-content')
                <x-admin.modal :id="'publish-'.$editor" :title="'Publish '.$pageDescription.' changes?'">
                    <x-slot:trigger>
                        <x-admin.button @click="$refs.modal.showModal()" x-bind:disabled="saving || (!dirty && status === 'published')" class="homepage-action-button max-sm:gap-1.5 max-sm:px-2 max-sm:text-xs" aria-haspopup="dialog" aria-controls="publish-{{ $editor }}">
                            <x-admin.icon name="rocket" class="size-4 max-[350px]:hidden" /> {{ $individual ? 'Publish' : 'Publish Changes' }}
                        </x-admin.button>
                    </x-slot:trigger>
                    <p class="text-sm leading-6 text-admin-muted">The full {{ $pageDescription }} will be validated before this revision goes live.</p>
                    <div class="mt-4 flex flex-wrap justify-end gap-2">
                        <x-admin.button variant="outline" @click="$refs.modal.close()" autofocus>Cancel</x-admin.button>
                        <x-admin.button @click="$refs.modal.close(); mutate('publish')">Publish {{ $individual ? 'Service' : $pageName }}</x-admin.button>
                    </div>
                </x-admin.modal>
            @endcan

            <x-admin.dropdown :label="'Additional '.$pageDescription.' actions'" class="ml-auto sm:ml-0">
                <x-slot:trigger class="homepage-action-button justify-center border border-admin-line bg-white px-2.5 hover:bg-admin-mint">
                    <x-admin.icon name="ellipsis" />
                </x-slot:trigger>
                <a href="{{ route($editorRoute.'.history', $routeParameters) }}" class="flex min-h-10 items-center gap-2 rounded-lg px-2 hover:bg-admin-mint"><x-admin.icon name="history" class="size-4" /> Revision History</a>
                <a href="{{ route($publicRoute, $routeParameters) }}" target="_blank" rel="noopener noreferrer" class="flex min-h-10 items-center gap-2 rounded-lg px-2 hover:bg-admin-mint"><x-admin.icon name="external" class="size-4" /> View Published {{ $pageName }}</a>
                <button type="button" :disabled="!dirty || saving" @click="discardChanges(); $el.closest('details').open = false" class="flex min-h-10 w-full cursor-pointer items-center gap-2 rounded-lg px-2 text-left hover:bg-admin-mint disabled:cursor-default disabled:opacity-55">
                    <x-admin.icon name="history" class="size-4" /> Discard Unsaved Changes
                </button>
            </x-admin.dropdown>
        </div>
    </div>

    <div x-show="message" x-text="message" x-ref="feedback" tabindex="-1" role="status" :data-tone="messageTone" class="homepage-feedback" x-cloak></div>

    <div class="homepage-surface-tabs" aria-label="{{ $pageTitle }} workspace controls">
        <button type="button" :aria-pressed="(tab === 'edit').toString()" @click="tab = 'edit'">Content editor</button>
        <button type="button" :aria-pressed="(tab === 'preview').toString()" @click="openPreview()">Website preview</button>
    </div>

    <div class="homepage-workspaces" :data-tab="tab" :data-preview="previewVisible.toString()">
        <x-admin.card class="homepage-sections-panel" aria-labelledby="homepage-sections-heading">
            @if ($individual)
                @yield('editor-navigation')
            @else
            <div class="shrink-0">
                <h2 id="homepage-sections-heading" class="font-serif text-[1.35rem] leading-tight tracking-[-.025em] text-admin-deep">{{ $editor === 'homepage' ? 'Homepage Sections' : 'Page Sections' }}</h2>
                <p class="mt-1 border-b border-admin-line pb-3 text-xs leading-5 text-admin-muted">{{ match ($editor) {
                    'homepage' => 'Save your changes as a draft before publishing to the website.',
                    'about' => 'Edit each section of the About the Practice page.',
                    default => 'Choose a section to edit. Save a draft before publishing changes.',
                } }}</p>
            </div>
            <nav class="homepage-panel-scroll mt-2 grid content-start gap-1.5" aria-label="{{ $pageTitle }} sections">
                @foreach ($sections as $key => [$name, $icon])
                    <button
                        type="button"
                        :aria-current="section === '{{ $key }}' ? 'true' : null"
                        @click="selectSection('{{ $key }}')"
                        class="homepage-section-link"
                    >
                        <x-admin.icon :name="$icon" class="size-[1.15rem] text-admin-forest" />
                        <span class="min-w-0 flex-1">{{ $name }}</span>
                        <span x-show="sectionHasErrors('{{ $key }}')" title="Validation errors" class="size-2 shrink-0 rounded-full bg-red-600" x-cloak><span class="sr-only">Validation errors</span></span>
                        <span x-show="sectionDirty('{{ $key }}') && !sectionHasErrors('{{ $key }}')" title="Unsaved changes" class="size-2 shrink-0 rounded-full bg-amber-500" x-cloak><span class="sr-only">Unsaved changes</span></span>
                        <x-admin.icon name="chevron-right" class="size-3.5" />
                    </button>
                @endforeach
            </nav>
            @endif
        </x-admin.card>

        <x-admin.card class="homepage-content-panel" aria-label="{{ $pageTitle }} content editor">
            @if ($individual)
                @yield('editor-mobile-navigation')
                @yield('editor-tabs')
            @else
            <div class="homepage-section-select">
                <label for="homepage-section-select" class="text-xs font-bold">{{ $editor === 'homepage' ? 'Homepage section' : ucfirst($pageDescription).' section' }}</label>
                <select id="homepage-section-select" x-model="section" @change="selectSection($event.target.value)" class="homepage-control">
                    @foreach ($sections as $key => [$name])
                        <option value="{{ $key }}">{{ $name }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-amber-800" x-show="sectionDirty(section)" x-cloak>Unsaved changes in this section</p>
                <p class="text-xs font-bold text-red-800" x-show="sectionHasErrors(section)" x-cloak>Review this section’s validation messages.</p>
            </div>

            @endif

            <div x-ref="contentScroller" class="homepage-panel-scroll" tabindex="0" role="region" aria-label="Section fields">
                <fieldset :disabled="saving" class="min-w-0">
                    @yield('editor-fields')
                </fieldset>
            </div>
        </x-admin.card>

        <x-admin.card class="homepage-preview-panel" aria-labelledby="homepage-live-preview">
            <div class="homepage-preview-toolbar">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="homepage-live-preview" class="text-base font-bold text-admin-deep sm:text-lg">Live Preview</h2>
                    <a :href="fullPreviewUrl" target="_blank" rel="noopener noreferrer" class="grid size-7 place-items-center rounded-md text-admin-forest hover:bg-admin-mint" title="Open full preview" aria-label="Open full preview"><x-admin.icon name="external" class="size-4" /></a>
                </div>
                <div class="homepage-device-tabs" aria-label="Preview device">
                    <button type="button" :aria-pressed="(viewport === 'desktop').toString()" @click="changeViewport('desktop')"><x-admin.icon name="monitor" class="size-3.5" /> Desktop</button>
                    <button type="button" :aria-pressed="(viewport === 'tablet').toString()" @click="changeViewport('tablet')"><x-admin.icon name="tablet" class="size-3.5" /> Tablet</button>
                    <button type="button" :aria-pressed="(viewport === 'mobile').toString()" @click="changeViewport('mobile')"><x-admin.icon name="mobile" class="size-3.5" /> Mobile</button>
                </div>
            </div>

            <div class="homepage-preview-frame" x-ref="previewViewport">
                <x-admin.loading label="Rendering preview" x-show="previewLoading" class="homepage-preview-loading" x-cloak />
                @if ($individual || $practicePage)
                    <div x-show="previewError" x-cloak class="absolute inset-0 z-10 grid place-items-center bg-admin-workspace p-4 text-center text-sm text-admin-muted" role="status">
                        <div><p>Preview could not be loaded.</p><button class="homepage-preview-action" type="button" @click="refreshPreview(true)">Try Again</button></div>
                    </div>
                @endif
                <iframe x-ref="previewFrame" :src="previewUrl || null" title="Read-only {{ $editor === 'services' ? 'Services' : $pageDescription }} preview" sandbox="allow-same-origin" referrerpolicy="no-referrer" tabindex="0" @load="previewLoaded()"></iframe>
            </div>

            <div class="homepage-preview-footer">
                <p x-text="sectionHidden ? 'This section is hidden in this preview.' : previewSource" class="text-xs text-admin-muted" aria-live="polite"></p>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="previewSection = section; findSection()" class="homepage-preview-action">Find section</button>
                    <button type="button" @click="refreshPreview(true)" :disabled="previewLoading" class="homepage-preview-action"><x-admin.icon name="refresh" class="size-3.5" /> Refresh</button>
                    <button type="button" @click="hidePreview()" class="homepage-preview-action">Hide</button>
                </div>
            </div>
        </x-admin.card>
    </div>

    @yield('editor-dialogs')

    <x-admin.media-picker :catalog-url="route($editorRoute.'.media.index', $routeParameters, absolute: false)" :upload-url="route($editorRoute.'.media.store', $routeParameters, absolute: false)" />
</div>
@endsection
