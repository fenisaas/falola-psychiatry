<div class="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] gap-2">
    <label class="relative block min-w-0">
        <span class="sr-only">Search testimonials</span>
        <x-admin.icon name="search" class="pointer-events-none absolute top-2.5 left-2.5 size-4 text-admin-muted" />
        <input type="search" x-model="query" placeholder="Search testimonials…" maxlength="100" class="homepage-control pl-8">
    </label>
    <label class="grid">
        <span class="sr-only">Filter by publication status</span>
        <select x-model="filter" class="homepage-control px-1.5 text-xs">
            <option value="">All statuses</option>
            <option>Published</option>
            <option>Draft</option>
            <option>Withdrawn</option>
        </select>
    </label>
</div>
