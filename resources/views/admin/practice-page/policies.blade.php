<div class="homepage-field-group">
    <h3 class="font-serif text-xl text-admin-deep">Policy Accordions</h3>
    <p class="text-xs leading-5 text-admin-muted">Edit, reorder, or hide existing accordion items. The review notes are shown only in the editor. Telehealth remains visible because it contains the Alabama location requirement.</p>
    <p x-show="errors['content.policies.order']" x-text="errors['content.policies.order']?.[0]" class="text-xs font-semibold text-red-800"></p>
    <template x-for="(key, index) in form.policies.order" :key="key">
        <details class="rounded-lg border border-admin-line bg-white">
            <summary class="cursor-pointer rounded-lg bg-stone-50 px-3 py-2 text-sm font-bold" x-text="form.policies.entries[key].title || 'Policy ' + (index + 1)"></summary>
            <div class="grid gap-3 px-3 py-3">
                <div class="flex flex-wrap gap-2">
                    <x-admin.button variant="outline" @click="movePolicy(key, -1)" x-bind:disabled="index === 0" class="min-h-8 py-1 text-xs">Move up</x-admin.button>
                    <x-admin.button variant="outline" @click="movePolicy(key, 1)" x-bind:disabled="index === form.policies.order.length - 1" class="min-h-8 py-1 text-xs">Move down</x-admin.button>
                </div>
                <label class="flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" x-model="form.policies.entries[key].visible" :disabled="key === 'telehealth'">
                    Show on the public page
                </label>
                <label class="grid gap-1 text-sm font-semibold">Policy heading
                    <input type="text" class="homepage-control" x-model="form.policies.entries[key].title" maxlength="180" :aria-invalid="Boolean(policyError(key, 'title'))">
                    <span class="text-xs text-red-800" x-text="policyError(key, 'title')"></span>
                </label>
                <label class="grid gap-1 text-sm font-semibold">Accordion summary
                    <textarea class="homepage-control" x-model="form.policies.entries[key].summary" rows="2" maxlength="6000" :aria-invalid="Boolean(policyError(key, 'summary'))"></textarea>
                    <span class="text-xs text-red-800" x-text="policyError(key, 'summary')"></span>
                </label>
                @foreach ($policyCatalog as $policyKey => $policy)
                    <p x-show="key === '{{ $policyKey }}'" class="rounded-lg bg-amber-50 p-2.5 text-xs leading-5 text-amber-950">{{ $policy['review_note'] }}</p>
                @endforeach
                <template x-for="(part, partIndex) in form.policies.entries[key].sections" :key="partIndex">
                    <fieldset class="grid gap-2 border-t border-admin-line pt-3">
                        <legend class="px-1 text-sm font-semibold" x-text="'Part ' + (partIndex + 1)"></legend>
                        <label class="grid gap-1 text-xs font-bold">Subheading
                            <input class="homepage-control" x-model="part.heading" maxlength="180" :aria-invalid="Boolean(policyError(key, 'sections.' + partIndex + '.heading'))">
                            <span class="text-red-800" x-text="policyError(key, 'sections.' + partIndex + '.heading')"></span>
                        </label>
                        <template x-for="(paragraph, paragraphIndex) in part.paragraphs" :key="paragraphIndex">
                            <label class="grid gap-1 text-xs font-bold">
                                <span x-text="'Paragraph ' + (paragraphIndex + 1)"></span>
                                <textarea class="homepage-control" x-model="part.paragraphs[paragraphIndex]" :readonly="key === 'telehealth' && partIndex === 0 && paragraphIndex === 2" :aria-invalid="Boolean(policyError(key, 'sections.' + partIndex + '.paragraphs.' + paragraphIndex))" rows="4" maxlength="6000"></textarea>
                                <span class="text-red-800" x-text="policyError(key, 'sections.' + partIndex + '.paragraphs.' + paragraphIndex)"></span>
                            </label>
                        </template>
                        <template x-for="(item, itemIndex) in part.items || []" :key="itemIndex">
                            <label class="grid gap-1 text-xs font-bold">
                                <span x-text="'List item ' + (itemIndex + 1)"></span>
                                <textarea class="homepage-control" x-model="part.items[itemIndex]" :aria-invalid="Boolean(policyError(key, 'sections.' + partIndex + '.items.' + itemIndex))" rows="2" maxlength="6000"></textarea>
                                <span class="text-red-800" x-text="policyError(key, 'sections.' + partIndex + '.items.' + itemIndex)"></span>
                            </label>
                        </template>
                    </fieldset>
                </template>
            </div>
        </details>
    </template>
</div>
