@props(['catalogUrl', 'uploadUrl'])

<div x-data="cmsMediaPicker" data-catalog="{{ $catalogUrl }}" data-upload="{{ $uploadUrl }}" @cms-media-open.window="openPicker($event.detail)">
    <dialog x-ref="picker" class="admin-modal m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-1.5rem)] max-w-3xl overflow-y-auto rounded-2xl border border-admin-line bg-white p-4 text-admin-ink shadow-lg sm:p-6" aria-labelledby="cms-media-picker-title">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h2 id="cms-media-picker-title" class="font-serif text-2xl text-admin-deep">Choose an image</h2>
                <p class="mt-1 text-sm text-admin-muted">Browse website images or upload a photograph.</p>
            </div>
            <button type="button" aria-label="Close image picker" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-lg hover:bg-admin-mint" @click="$refs.picker.close()"><x-admin.icon name="close" /></button>
        </div>

        <p x-show="error" x-text="error" role="alert" class="mb-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm font-semibold text-red-900" x-cloak></p>

        <form @submit.prevent="upload()" class="mb-5 grid gap-3 rounded-xl border border-admin-line bg-admin-workspace/60 p-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end">
            <label class="grid min-w-0 gap-1 text-xs font-bold">Upload image
                <input x-ref="file" type="file" accept=".jpg,.jpeg,.png,.webp" @change="uploadFile = $event.target.files[0]" class="homepage-control text-xs file:mr-2 file:cursor-pointer file:border-0 file:bg-transparent file:font-bold file:text-admin-forest">
            </label>
            <label class="grid min-w-0 gap-1 text-xs font-bold">Alternative text
                <input x-model="uploadAlt" type="text" maxlength="250" class="homepage-control text-sm" placeholder="Describe the photo">
            </label>
            <x-admin.button type="submit" x-bind:disabled="!uploadFile || uploading">
                <span x-text="uploading ? 'Uploading…' : 'Upload and select'">Upload and select</span>
            </x-admin.button>
            <p class="text-xs leading-5 text-admin-muted sm:col-span-3">JPEG, PNG or WebP · up to 8 MB · 320 × 180 px minimum</p>
        </form>

        <label class="mb-3 grid gap-1 text-xs font-bold">Search images
            <input type="search" x-model="search" @input.debounce.300ms="load(1)" class="homepage-control" maxlength="80" placeholder="Search by filename or alternative text">
        </label>
        <x-admin.loading label="Loading images" x-show="loading" x-cloak class="min-h-24" />

        <div x-show="!loading" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            <template x-for="image in images" :key="image.id">
                <button type="button" @click="choose(image)" :disabled="!image.url" class="grid min-w-0 cursor-pointer content-start gap-1 rounded-xl border border-admin-line bg-white p-2 text-left hover:border-admin-forest hover:bg-admin-mint disabled:cursor-not-allowed">
                    <img :src="image.url" x-show="image.url" alt="" loading="lazy" class="aspect-[3/2] w-full rounded-lg bg-admin-workspace object-cover">
                    <span x-show="!image.url" class="grid aspect-[3/2] place-items-center rounded-lg bg-admin-workspace p-2 text-center text-xs text-admin-muted">Preview unavailable</span>
                    <span x-text="image.name" class="text-xs font-bold break-all"></span>
                    <span x-text="imageDetails(image)" class="text-[0.6875rem] leading-tight text-admin-muted"></span>
                    <span x-show="image.alt" x-text="image.alt" class="line-clamp-2 text-[0.6875rem] leading-tight text-admin-muted"></span>
                </button>
            </template>
        </div>
        <p x-show="!loading && images.length === 0" class="py-5 text-sm text-admin-muted">No images match your search.</p>
        <div x-show="last > 1" class="mt-4 flex items-center justify-between gap-2 text-sm">
            <x-admin.button variant="outline" x-bind:disabled="current <= 1 || loading" @click="load(current - 1)">Previous</x-admin.button>
            <span x-text="`Page ${current} of ${last}`"></span>
            <x-admin.button variant="outline" x-bind:disabled="current >= last || loading" @click="load(current + 1)">Next</x-admin.button>
        </div>
    </dialog>
</div>
