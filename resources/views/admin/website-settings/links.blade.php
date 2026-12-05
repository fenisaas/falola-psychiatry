<div class="grid gap-2">
    <h3 class="text-sm font-bold">{{ $group === 'header' ? 'Navigation Links' : 'Footer Links' }}</h3>
    <template x-for="(key, index) in form.{{ $group }}.order" :key="key">
        <fieldset class="grid gap-2.5 rounded-xl border border-admin-line p-3">
            <legend class="px-1 text-xs font-bold text-admin-muted" x-text="destinationLabels[key]"></legend>
            <label class="grid gap-1 text-xs font-bold">Display Label
                <input type="text" x-model="form.{{ $group }}.links[key].label" maxlength="40" :aria-invalid="Boolean(errors['content.{{ $group }}.links.' + key + '.label'])" class="homepage-control">
                <span x-show="errors['content.{{ $group }}.links.' + key + '.label']" x-text="errors['content.{{ $group }}.links.' + key + '.label']?.[0]" class="text-red-800"></span>
            </label>
            <div class="flex flex-wrap items-center gap-2">
                @if ($group === 'header')
                    <label class="mr-auto flex min-h-9 items-center gap-2 text-xs font-semibold"><input type="checkbox" x-model="form.header.links[key].visible"> Show in navigation</label>
                @endif
                <button type="button" @click="moveItem(form.{{ $group }}.order, index, -1)" :disabled="index === 0" :aria-label="'Move ' + destinationLabels[key] + ' up'" class="homepage-preview-action min-h-9 border border-admin-line px-2">Move up</button>
                <button type="button" @click="moveItem(form.{{ $group }}.order, index, 1)" :disabled="index === form.{{ $group }}.order.length - 1" :aria-label="'Move ' + destinationLabels[key] + ' down'" class="homepage-preview-action min-h-9 border border-admin-line px-2">Move down</button>
            </div>
        </fieldset>
    </template>
</div>
