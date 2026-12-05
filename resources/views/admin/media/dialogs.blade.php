<dialog x-ref="upload" @cancel.prevent="if (!uploading) $el.close()" @close="uploadTrigger?.focus()" class="media-dialog" aria-labelledby="media-upload-heading">
    <header class="flex items-center justify-between gap-2">
        <h2 id="media-upload-heading" class="font-serif text-2xl text-admin-deep" x-text="replacement ? 'Upload Replacement' : 'Upload Media'"></h2>
        <button type="button" aria-label="Close upload" class="media-dialog-close" @click="$refs.upload.close()" :disabled="uploading"><x-admin.icon name="close" class="size-5" /></button>
    </header>
    <div class="mt-2 grid gap-1 text-sm text-admin-muted" x-show="replacement">
        <p>Upload a new asset for <strong x-text="replacement?.name"></strong>. The original and every existing placement are preserved.</p>
        <ul class="grid gap-1">
            <template x-for="(location, i) in replacement?.locations?.filter(location => location.editor) ?? []" :key="i">
                <li><a :href="location.editor" class="font-semibold text-admin-forest underline" x-text="location.page + ' – ' + location.section"></a></li>
            </template>
        </ul>
    </div>
    <p class="mt-2 text-sm text-admin-muted">Choose JPEG, PNG or WebP images up to 8 MB each.</p>
    <label @dragover.prevent @drop.prevent="addFiles($event.dataTransfer.files)" class="media-drop-zone">
        <x-admin.icon name="upload" class="size-6 text-admin-forest" />
        <span class="text-sm font-bold text-admin-forest">Choose image files</span>
        <span class="text-xs text-admin-muted">or drop images here</span>
        <input type="file" accept=".jpg,.jpeg,.png,.webp" x-ref="uploadFiles" :multiple="!replacement" :disabled="uploading" @change="addFiles($el.files); $el.value = ''" class="sr-only">
    </label>
    <ul class="grid gap-2">
        <template x-for="(item, index) in uploadQueue" :key="item.key">
            <li class="grid gap-1.5 rounded-lg border border-admin-line p-2.5">
                <div class="flex items-start justify-between gap-2">
                    <strong class="min-w-0 text-sm wrap-anywhere" x-text="item.name"></strong>
                    <button type="button" class="min-h-8 text-xs font-bold text-admin-muted underline" x-show="item.state !== 'done'" :disabled="uploading" @click="uploadQueue.splice(index, 1)">Remove</button>
                </div>
                <p class="text-xs" :class="item.state === 'failed' ? 'text-red-800' : 'text-admin-muted'" role="status" x-text="item.message"></p>
                <label x-show="item.state !== 'done'" class="grid gap-0.5 text-xs font-semibold">Default alternative text (optional)
                    <input x-model="item.alt" :disabled="uploading" maxlength="250" class="homepage-control">
                </label>
            </li>
        </template>
    </ul>
    <p x-show="uploadNotice" x-text="uploadNotice" role="status" class="mt-3 rounded-lg bg-admin-mint p-2 text-sm text-admin-deep"></p>
    <footer class="mt-4 flex flex-wrap justify-end gap-2">
        <x-admin.button variant="outline" @click="$refs.upload.close()" x-bind:disabled="uploading">Done</x-admin.button>
        <x-admin.button @click="uploadFiles()" x-bind:disabled="uploading || !uploadQueue.some(item => item.state !== 'done')">
            <span x-text="uploading ? 'Processing…' : uploadQueue.some(item => item.state === 'failed') ? 'Retry Remaining' : 'Upload Images'"></span>
        </x-admin.button>
    </footer>
</dialog>

<dialog x-ref="usageReport" class="media-dialog max-w-2xl" aria-labelledby="media-usage-heading">
    <header class="flex items-center justify-between gap-2">
        <h2 id="media-usage-heading" class="font-serif text-2xl text-admin-deep">Media Usage Report</h2>
        <button type="button" aria-label="Close usage report" class="media-dialog-close" @click="$refs.usageReport.close()"><x-admin.icon name="close" class="size-5" /></button>
    </header>
    <p x-show="!report && !reportError" role="status" class="mt-4 text-sm text-admin-muted">Checking media usage and storage…</p>
    <p x-show="reportError" class="mt-3 rounded-lg bg-red-50 p-2 text-sm text-red-800" role="alert"><span x-text="reportError"></span> <button type="button" @click="refreshReport()" class="font-bold underline">Retry report</button></p>
    <template x-if="report">
        <div class="mt-3 grid gap-4">
            <dl class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                @foreach (['total' => ['Total assets', 'all'], 'bundled' => ['Bundled', 'bundled'], 'uploaded' => ['Uploaded', 'uploaded'], 'published' => ['Used by published content', 'published'], 'draft' => ['Draft only', 'draft'], 'historical' => ['Historical only', 'historical'], 'retained' => ['Other protected references', 'retained'], 'unused' => ['No known references', 'unused']] as $key => [$label, $filter])
                    <div class="rounded-lg border border-admin-line bg-stone-50 p-3">
                        <dt class="text-xs font-semibold leading-tight text-admin-muted">{{ $label }}</dt>
                        <dd><button type="button" class="min-h-9 text-xl font-bold text-admin-forest hover:underline" @click="reportFilter('{{ $filter }}')" :aria-label="'Browse {{ $label }} · ' + report.summary.{{ $key }}" x-text="report.summary.{{ $key }}"></button></dd>
                    </div>
                @endforeach
                <div class="rounded-lg border border-admin-line bg-stone-50 p-3">
                    <dt class="text-xs font-semibold text-admin-muted">Measured storage</dt>
                    <dd class="mt-1 text-xl font-bold text-admin-forest" x-text="sizeLabel(report.summary.bytes)"></dd>
                    <dd class="text-xs text-admin-muted" x-text="report.summary.measured + ' files measured'"></dd>
                </div>
            </dl>
            <p class="text-sm text-admin-muted" x-text="report.summary.counts.published + ' published placements · ' + report.summary.counts.draft + ' draft placements · ' + report.summary.counts.historical + ' historical placements'"></p>
            <section>
                <h3 class="font-serif text-lg text-admin-deep">Missing or Unavailable Files (<span x-text="report.missing.length"></span>)</h3>
                <p x-show="!report.missing.length" class="text-sm text-admin-muted">All catalogued files are available.</p>
                <ul class="divide-y divide-admin-line">
                    <template x-for="asset in report.missing" :key="asset.id">
                        <li><button type="button" @click="inspectReportAsset(asset)" class="min-h-10 text-left text-sm font-semibold wrap-anywhere text-admin-forest underline" x-text="asset.name"></button></li>
                    </template>
                </ul>
            </section>
            <section x-show="report.pending.length">
                <h3 class="font-serif text-lg text-admin-deep">Pending File Deletions</h3>
                <ul class="divide-y divide-admin-line">
                    <template x-for="item in report.pending" :key="item.retry">
                        <li class="flex flex-wrap items-center justify-between gap-2 break-all py-2 text-sm"><span x-text="item.name"></span>
                            <x-admin.button variant="outline" @click="retryCleanup(item)" x-bind:disabled="retrying !== null">Retry File Deletion</x-admin.button>
                        </li>
                    </template>
                </ul>
            </section>
            <p class="text-xs text-admin-muted">Bundled assets are protected, including files with no known placement. Inline insurance marks and the default favicon are maintained with the website code.</p>
        </div>
    </template>
</dialog>

<dialog x-ref="confirmDeletion" @cancel.prevent="if (!deleting) $el.close()" class="media-dialog max-w-md" aria-labelledby="media-delete-heading">
    <h2 id="media-delete-heading" class="font-serif text-2xl text-admin-deep">Delete this asset?</h2>
    <p class="mt-2 text-sm leading-6 wrap-anywhere text-admin-muted"><strong x-text="details?.name"></strong> will be permanently removed after its references are checked again.</p>
    <p x-show="deleteError" x-text="deleteError" role="alert" class="mt-3 text-sm text-red-800"></p>
    <div class="mt-4 flex flex-wrap justify-end gap-2">
        <x-admin.button variant="outline" @click="$refs.confirmDeletion.close()" x-bind:disabled="deleting" autofocus>Cancel</x-admin.button>
        <x-admin.button variant="danger" @click="deleteAsset()" x-bind:disabled="deleting">Delete Asset</x-admin.button>
    </div>
</dialog>
