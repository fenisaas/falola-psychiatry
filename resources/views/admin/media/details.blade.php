<x-admin.card class="media-details" x-show="selectedId !== null" aria-labelledby="media-details-heading" x-cloak>
    <div class="flex items-center justify-between gap-2">
        <h2 id="media-details-heading" class="font-serif text-[1.35rem] text-admin-deep">Media Details</h2>
        <button type="button" class="grid size-10 cursor-pointer place-items-center rounded-lg hover:bg-admin-mint" aria-label="Close media details" x-ref="closeDetails" @click="closeDetails()">
            <x-admin.icon name="close" class="size-5" />
        </button>
    </div>
    <p x-show="detailsLoading" role="status" class="p-4 text-sm text-admin-muted">Loading asset details…</p>
    <p x-show="detailsError" x-text="detailsError" role="alert" class="mb-3 rounded-lg bg-red-50 p-2 text-sm text-red-800"></p>
    <template x-if="details">
        <div class="grid gap-3">
            <div class="media-detail-image">
                <img x-show="details.available" :src="details.available ? details.preview : null" :alt="details.alt || details.name" x-on:error="$el.hidden = true; $el.nextElementSibling.hidden = false">
                <span class="p-6 text-sm text-admin-muted" :hidden="details.available">Preview unavailable</span>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="min-w-0 text-sm font-bold wrap-anywhere text-admin-ink" x-text="details.name"></h3>
                <span class="media-status" :data-status="details.status" x-text="details.statusLabel"></span>
            </div>
            <dl class="media-metadata">
                <dt>Type</dt><dd x-text="details.mime"></dd>
                <dt>Dimensions</dt><dd x-text="dimensions(details)"></dd>
                <dt>File size</dt><dd x-text="sizeLabel(details.bytes)"></dd>
                <dt>Source</dt><dd x-text="details.source"></dd>
                <dt x-show="details.uploaded">Uploaded</dt><dd x-show="details.uploaded" x-text="details.uploaded"></dd>
                <dt x-show="details.uploader">Uploaded by</dt><dd x-show="details.uploader" x-text="details.uploader"></dd>
            </dl>

            <section aria-labelledby="media-alt-heading" class="grid gap-1.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 id="media-alt-heading" class="text-sm font-bold">Default Alternative Text</h3>
                    <x-admin.button variant="outline" @click="alt = details.alt ?? ''; detailsError = ''; editingAlt = true; $nextTick(() => $refs.altInput.focus())" x-show="!editingAlt" class="min-h-8 px-2 text-xs"><x-admin.icon name="pencil" class="size-3" /> Edit</x-admin.button>
                </div>
                <p x-show="!editingAlt" class="rounded-lg border border-admin-line bg-stone-50 p-2.5 text-sm wrap-anywhere" x-text="details.alt || 'No default alternative text'"></p>
                <form x-show="editingAlt" @submit.prevent="saveAlt()" class="grid gap-2">
                    <label class="sr-only" for="media-default-alt">Default alternative text</label>
                    <textarea id="media-default-alt" x-ref="altInput" x-model="alt" maxlength="250" rows="3" class="homepage-control w-full"></textarea>
                    <p class="text-xs text-admin-muted">Used as a starting point for future selections. Edit a page to change existing image text.</p>
                    <div class="flex flex-wrap justify-end gap-2">
                        <x-admin.button variant="outline" @click="editingAlt = false" x-bind:disabled="savingAlt">Cancel</x-admin.button>
                        <x-admin.button type="submit" x-bind:disabled="savingAlt">Save Alt Text</x-admin.button>
                    </div>
                </form>
            </section>

            <section aria-labelledby="media-used-on" class="grid gap-1.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 id="media-used-on" class="text-sm font-bold">Used On (<span x-text="details.locations.length"></span>)</h3>
                    <button type="button" class="min-h-9 text-xs font-bold text-admin-forest underline" x-show="details.locations.length > 3" @click="showAllLocations = !showAllLocations" x-text="showAllLocations ? 'Show fewer' : 'View all usage'" :aria-expanded="String(showAllLocations)"></button>
                </div>
                <p x-show="!details.locations.length" class="text-sm text-admin-muted">No known references.</p>
                <ul class="divide-y divide-admin-line">
                    <template x-for="(location, index) in details.locations" :key="index">
                        <li x-show="index < 3 || showAllLocations" class="grid gap-1 py-2 text-xs">
                            <div class="flex items-start gap-1.5">
                                <x-admin.icon name="file" class="size-4 shrink-0" />
                                <span class="leading-tight" x-text="location.page + ' – ' + location.section"></span>
                                <a x-show="location.editor" :href="location.editor" :aria-label="'Edit ' + location.page" class="ml-auto grid size-6 shrink-0 place-items-center text-admin-forest"><x-admin.icon name="external" class="size-3.5" /></a>
                            </div>
                            <div class="ml-5 flex flex-wrap gap-x-2 text-admin-muted">
                                <span x-text="stateLabel(location.state) + (location.revision ? ' · Revision ' + location.revision : '')"></span>
                                <a x-show="location.preview" :href="location.preview" class="font-semibold text-admin-forest underline" target="_blank" rel="noopener noreferrer">Preview revision</a>
                            </div>
                        </li>
                    </template>
                </ul>
            </section>

            <div class="border-t border-admin-line pt-3">
                <div class="flex flex-wrap gap-2">
                    <x-admin.button variant="outline" @click="openUpload(details)" class="flex-1 px-2 text-xs"><x-admin.icon name="refresh" class="size-4" /> Replace</x-admin.button>
                    <a x-show="details.available" :href="details.download" download class="media-download"><x-admin.icon name="download" class="size-4" /> Download</a>
                    <button type="button" class="media-delete" @click="deleteError = ''; $refs.confirmDeletion.showModal()" :disabled="Boolean(details.deleteReason)" :aria-describedby="details.deleteReason ? 'media-delete-reason' : null"><x-admin.icon name="trash" class="size-4" /> Delete</button>
                </div>
                <p x-show="details.deleteReason" x-text="details.deleteReason" id="media-delete-reason" class="mt-2 text-xs text-admin-muted"></p>
            </div>
        </div>
    </template>
</x-admin.card>
