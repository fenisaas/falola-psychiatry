<div id="{{ $historyRegionId ?? 'testimonial-history' }}" x-show="workspace === 'history'" class="grid gap-2" x-cloak>
    <h2 class="individual-editor-heading">Revision History</h2>
    <p class="text-xs leading-5 text-admin-muted">Restoring an entry copies its content into the current draft and preserves the current order. Restoring order is a separate action.</p>
    <p x-show="historyLoading" class="text-sm text-admin-muted" role="status">Loading history…</p>
    <template x-for="revision in historyEntries" :key="revision.id">
        <article class="individual-editor-section">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold" x-text="'Revision ' + revision.number"></h3>
                <span class="testimonial-status capitalize" x-text="revision.status"></span>
            </div>
            <p class="text-xs text-admin-muted" x-text="revision.author + ' · ' + revision.created"></p>
            <p class="text-xs text-admin-muted" x-show="revision.published" x-text="'Published ' + revision.published"></p>
            <p class="text-xs text-admin-muted" x-text="revision.summary"></p>
            <div class="flex flex-wrap gap-1">
                <button type="button" class="homepage-preview-action" @click="showHistoryPreview(revision)">Preview</button>
                <button type="button" class="homepage-preview-action" x-show="revision.entries.includes(selected)" @click="restore(revision, false)">Restore selected entry</button>
                <button type="button" class="homepage-preview-action" @click="restore(revision, true)">Restore order</button>
            </div>
        </article>
    </template>
    <div class="flex flex-wrap gap-2">
        <button type="button" class="homepage-preview-action" x-show="historyPage > 1" @click="loadHistory(historyPage - 1)">Previous revisions</button>
        <button type="button" class="homepage-preview-action" x-show="historyMore" @click="loadHistory(historyPage + 1)">More revisions</button>
    </div>
</div>
