@extends('admin.layout')

@section('title', 'Edit Homepage')

@section('content')
<div
    class="homepage-editor"
    x-data="homepageEditor"
    data-state="{{ json_encode($editorState, JSON_THROW_ON_ERROR) }}"
    @cms-media-picked="chooseImage($event.detail)"
>
    <div class="homepage-toolbar">
        <div class="min-w-0">
            <h1 class="font-serif text-[1.9rem] leading-tight tracking-[-.025em] text-admin-deep sm:text-[2rem]">Edit Homepage</h1>
            <p class="mt-0.5 text-sm leading-5 text-admin-muted">Manage the content and sections that appear on your homepage.</p>
        </div>

        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto sm:gap-2.5">
            <span class="homepage-publication-status" :data-draft="(dirty || status === 'draft').toString()" aria-live="polite">
                <span aria-hidden="true" class="size-1.5 rounded-full bg-current"></span>
                <span x-text="statusLabel">{{ $editorState['status'] === 'draft' ? 'Saved draft · awaiting publication' : 'Published' }}</span>
            </span>
            <x-admin.button variant="outline" x-ref="previewAction" @click="openPreview()" class="homepage-action-button max-sm:gap-1.5 max-sm:px-2 max-sm:text-xs">
                <x-admin.icon name="eye" class="size-4" /> Preview
            </x-admin.button>
            <x-admin.button variant="outline" @click="mutate('draft')" x-bind:disabled="saving || !dirty" class="homepage-action-button homepage-save max-sm:gap-1.5 max-sm:px-2 max-sm:text-xs">
                <x-admin.icon name="file" class="size-4" /> <span x-text="saving ? 'Saving…' : 'Save Draft'">Save Draft</span>
            </x-admin.button>

            @can('publish-website-content')
                <x-admin.modal id="publish-homepage" title="Publish homepage changes?">
                    <x-slot:trigger>
                        <x-admin.button @click="$refs.modal.showModal()" x-bind:disabled="saving || (!dirty && status === 'published')" class="homepage-action-button max-sm:gap-1.5 max-sm:px-2 max-sm:text-xs" aria-haspopup="dialog" aria-controls="publish-homepage">
                            <x-admin.icon name="rocket" class="size-4 max-[350px]:hidden" /> Publish Changes
                        </x-admin.button>
                    </x-slot:trigger>
                    <p class="text-sm leading-6 text-admin-muted">The full homepage will be validated before this revision goes live.</p>
                    <div class="mt-4 flex flex-wrap justify-end gap-2">
                        <x-admin.button variant="outline" @click="$refs.modal.close()" autofocus>Cancel</x-admin.button>
                        <x-admin.button @click="$refs.modal.close(); mutate('publish')">Publish Homepage</x-admin.button>
                    </div>
                </x-admin.modal>
            @endcan

            <x-admin.dropdown label="Additional homepage actions" class="ml-auto sm:ml-0">
                <x-slot:trigger class="homepage-action-button justify-center border border-admin-line bg-white px-2.5 hover:bg-admin-mint">
                    <x-admin.icon name="ellipsis" />
                </x-slot:trigger>
                <a href="{{ route('admin.homepage.history') }}" class="flex min-h-10 items-center gap-2 rounded-lg px-2 hover:bg-admin-mint"><x-admin.icon name="history" class="size-4" /> Revision History</a>
                <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer" class="flex min-h-10 items-center gap-2 rounded-lg px-2 hover:bg-admin-mint"><x-admin.icon name="external" class="size-4" /> View Published Homepage</a>
                <button type="button" :disabled="!dirty || saving" @click="discardChanges(); $el.closest('details').open = false" class="flex min-h-10 w-full cursor-pointer items-center gap-2 rounded-lg px-2 text-left hover:bg-admin-mint disabled:cursor-default disabled:opacity-55">
                    <x-admin.icon name="history" class="size-4" /> Discard Unsaved Changes
                </button>
            </x-admin.dropdown>
        </div>
    </div>

    <div x-show="message" x-text="message" x-ref="feedback" tabindex="-1" role="status" :data-tone="messageTone" class="homepage-feedback" x-cloak></div>

    <div class="homepage-surface-tabs" aria-label="Homepage workspace controls">
        <button type="button" :aria-pressed="(tab === 'edit').toString()" @click="tab = 'edit'">Content editor</button>
        <button type="button" :aria-pressed="(tab === 'preview').toString()" @click="openPreview()">Website preview</button>
    </div>

    <div class="homepage-workspaces" :data-tab="tab" :data-preview="previewVisible.toString()">
        <x-admin.card class="homepage-sections-panel" aria-labelledby="homepage-sections-heading">
            <div class="shrink-0">
                <h2 id="homepage-sections-heading" class="font-serif text-[1.35rem] leading-tight tracking-[-.025em] text-admin-deep">Homepage Sections</h2>
                <p class="mt-1 border-b border-admin-line pb-3 text-xs leading-5 text-admin-muted">Save your changes as a draft before publishing to the website.</p>
            </div>
            <nav class="homepage-panel-scroll mt-2 grid content-start gap-1.5" aria-label="Homepage sections">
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
        </x-admin.card>

        <x-admin.card class="homepage-content-panel" aria-label="Homepage content editor">
            <div class="homepage-section-select">
                <label for="homepage-section-select" class="text-xs font-bold">Homepage section</label>
                <select id="homepage-section-select" x-model="section" @change="selectSection($event.target.value)" class="homepage-control">
                    @foreach ($sections as $key => [$name])
                        <option value="{{ $key }}">{{ $name }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-amber-800" x-show="sectionDirty(section)" x-cloak>Unsaved changes in this section</p>
                <p class="text-xs font-bold text-red-800" x-show="sectionHasErrors(section)" x-cloak>Review this section’s validation messages.</p>
            </div>

            <div x-ref="contentScroller" class="homepage-panel-scroll" tabindex="0" role="region" aria-label="Section fields">
                <fieldset :disabled="saving" class="min-w-0">
                    <div x-show="section === 'hero'" x-cloak data-editor-section="hero">
                        @include('admin.homepage.section-heading', ['section' => 'hero'])
                        <div class="grid gap-3">
                            <x-admin.homepage-field section="hero" field="heading" label="Headline" kind="textarea" rows="2" maxlength="150" required class="homepage-hero-headline" />
                            <x-admin.homepage-field section="hero" field="description" label="Description" kind="textarea" rows="4" maxlength="1200" required class="homepage-hero-description" />
                        </div>

                        <div class="homepage-field-group">
                            <h3 class="text-sm font-bold">Primary Button</h3>
                            <div class="homepage-field-pair">
                                <x-admin.homepage-field section="hero" field="primary_label" label="Button Text" maxlength="80" />
                                <label class="grid min-w-0 content-start gap-1 text-[0.8125rem] font-bold">Button Link
                                    <span class="homepage-control flex items-center gap-2 bg-stone-50 font-medium text-admin-muted"><x-admin.icon name="lock" class="size-4" /> {{ route('appointments', absolute: false) }}</span>
                                </label>
                            </div>
                        </div>

                        <div class="homepage-field-group">
                            <h3 class="text-sm font-bold">Secondary Button</h3>
                            <x-admin.homepage-field section="hero" field="secondary_visible" label="Show secondary button" kind="toggle" />
                            <div class="homepage-field-pair" x-show="form.hero.secondary_visible">
                                <x-admin.homepage-field section="hero" field="secondary_label" label="Button Text" maxlength="80" />
                                <x-admin.homepage-field section="hero" field="secondary_route" label="Button Link" kind="select" :choices="$destinations" />
                            </div>
                        </div>

                        <div class="homepage-field-group">
                            <h3 class="text-sm font-bold">Hero Images (Carousel)</h3>
                            <p class="-mt-1 text-xs leading-5 text-admin-muted">Add, reorder or remove photographs for the rotating hero banner.</p>
                            <div class="homepage-hero-gallery">
                                <template x-for="(slide, index) in form.hero.images" :key="index">
                                    <div class="relative aspect-square min-w-0 overflow-hidden rounded-lg border border-admin-line bg-admin-workspace">
                                        <img :src="media[slide.media_id]?.url" alt="" class="size-full object-cover">
                                        <button type="button" :aria-label="`Image ${index + 1} options`" aria-haspopup="dialog" @click="openSlide(index)" class="absolute top-1 right-1 grid size-7 place-items-center rounded-md border border-admin-line bg-white shadow-sm hover:bg-admin-mint">
                                            <x-admin.icon name="ellipsis" class="size-4 rotate-90" />
                                        </button>
                                        <span x-show="index === 0" class="absolute bottom-1 left-1 rounded-md bg-admin-forest px-1.5 py-0.5 text-[0.625rem] font-bold text-white">Primary</span>
                                    </div>
                                </template>
                                <button type="button" x-show="form.hero.images.length < {{ $maxHeroImages }}" @click="pickImage('hero')" class="grid aspect-square min-w-0 content-center justify-items-center gap-1 rounded-lg border border-dashed border-admin-forest/35 bg-admin-workspace/40 px-1 text-center text-[0.6875rem] font-bold text-admin-forest hover:bg-admin-mint">
                                    <x-admin.icon name="image" /> Add Image
                                </button>
                            </div>
                            <p x-show="sectionHasErrors('hero') && Object.keys(errors).some(key => key.startsWith('content.hero.images'))" x-text="Object.entries(errors).find(([key]) => key.startsWith('content.hero.images'))?.[1]?.[0]" class="text-xs font-semibold text-red-800" x-cloak></p>
                            <p class="text-xs leading-5 text-admin-muted">For best results, use photographs around 1920 × 800 px.</p>
                        </div>
                    </div>

                    @include('admin.homepage.section-editors')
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
                <iframe x-ref="previewFrame" :src="previewUrl || null" title="Read-only homepage preview" sandbox="allow-same-origin" referrerpolicy="no-referrer" tabindex="0" @load="previewLoaded()"></iframe>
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

    <dialog x-ref="slideDialog" class="admin-modal m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-1.5rem)] max-w-lg overflow-y-auto rounded-2xl border border-admin-line bg-white p-5 text-admin-ink shadow-lg" aria-labelledby="homepage-slide-heading">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 id="homepage-slide-heading" class="font-serif text-2xl text-admin-deep">Hero image options</h2>
            <button type="button" aria-label="Close image options" @click="$refs.slideDialog.close()" class="grid size-10 place-items-center rounded-lg hover:bg-admin-mint"><x-admin.icon name="close" /></button>
        </div>
        <template x-if="form.hero?.images[slideIndex]">
            <div class="grid gap-3">
                <img :src="media[form.hero.images[slideIndex].media_id]?.url" alt="" class="aspect-video w-full rounded-lg object-cover">
                <div class="homepage-field-pair">
                    <label class="grid gap-1 text-sm font-bold">Image alternative text
                        <input x-model="form.hero.images[slideIndex].alt" maxlength="250" class="homepage-control">
                    </label>
                    <label class="grid gap-1 text-sm font-bold">Image positioning
                        <select x-model="form.hero.images[slideIndex].position" class="homepage-control">
                            @foreach ($positions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-admin.button variant="outline" @click="moveSlide(0)" x-bind:disabled="slideIndex === 0">Set as primary</x-admin.button>
                    <x-admin.button variant="outline" @click="moveSlide(slideIndex - 1)" x-bind:disabled="slideIndex === 0">Move earlier</x-admin.button>
                    <x-admin.button variant="outline" @click="moveSlide(slideIndex + 1)" x-bind:disabled="slideIndex === form.hero.images.length - 1">Move later</x-admin.button>
                    <x-admin.button variant="outline" @click="replaceSlide()">Replace image</x-admin.button>
                    <x-admin.button variant="outline" @click="removeSlide()" class="text-red-800">Remove image</x-admin.button>
                </div>
            </div>
        </template>
    </dialog>

    <x-admin.media-picker :catalog-url="route('admin.homepage.media.index', absolute: false)" :upload-url="route('admin.homepage.media.store', absolute: false)" />
</div>
@endsection
