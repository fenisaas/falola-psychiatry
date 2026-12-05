<div id="insurance-content" x-show="workspace === 'content'" class="grid gap-3">
    <section class="individual-editor-section">
        <h2 class="individual-editor-heading" x-text="metadata[selected] ? 'Edit Insurance Provider' : 'New Insurance Provider'"></h2>
        <label class="grid gap-1 text-sm font-bold">Provider Name
            <input x-model="current.name" :aria-invalid="Boolean(fieldError('name'))" maxlength="150" class="homepage-control" required>
            <span class="text-xs text-red-800" x-text="fieldError('name')"></span>
        </label>

        <div class="grid gap-2">
            <h3 class="text-sm font-bold">Display Logo</h3>
            <div class="grid items-center gap-2 min-[420px]:grid-cols-[minmax(0,1fr)_auto]">
                <div class="insurance-logo-preview">
                    <img x-show="logoUrl" :src="logoUrl" :alt="current.alt || ''" class="size-full max-h-28 object-contain">
                    @foreach ($badges as $badge)
                        <div data-badge="{{ $badge }}" x-show="current.use_badge && metadata[selected]?.badge === $el.dataset.badge">
                            <x-site.insurance-logo :name="$badge" :badge="$badge" />
                        </div>
                    @endforeach
                    <p x-show="!logoUrl && !current.use_badge" class="text-xs text-admin-muted">The public card will show the provider name.</p>
                </div>
                <div class="grid gap-2">
                    <x-admin.button variant="outline" @click="pickImage('provider')" aria-haspopup="dialog" class="min-h-9 px-2 text-xs">
                        <x-admin.icon name="image" class="size-4" /> <span x-text="logoUrl || current.use_badge ? 'Replace Logo' : 'Choose Logo'"></span>
                    </x-admin.button>
                    <x-admin.button variant="outline" x-show="current.media_id || current.use_badge" @click="removeLogo()" class="min-h-9 px-2 text-xs">Remove Logo</x-admin.button>
                </div>
            </div>
            <p class="text-xs leading-5 text-admin-muted">Upload a JPEG, PNG, or WebP image. PNG and WebP can retain transparency.</p>
            <p class="text-xs text-red-800" x-text="fieldError('media_id')"></p>
        </div>

        <label x-show="current.media_id !== null" class="grid gap-1 text-sm font-bold">Alternative Text
            <input x-model="current.alt" :aria-invalid="Boolean(fieldError('alt'))" maxlength="250" class="homepage-control">
            <span class="text-xs text-red-800" x-text="fieldError('alt')"></span>
        </label>
        <label class="grid gap-1 text-sm font-bold">Provider Display Name (Optional)
            <input x-model="current.display_name" :aria-invalid="Boolean(fieldError('display_name'))" maxlength="150" class="homepage-control">
            <span class="text-xs font-normal text-admin-muted">Use if a different public label is needed.</span>
            <span class="text-xs text-red-800" x-text="fieldError('display_name')"></span>
        </label>
    </section>
</div>

<div id="insurance-display" x-show="workspace === 'display'" class="grid gap-3">
    <section class="individual-editor-section">
        <h2 class="individual-editor-heading">Display Settings</h2>
        <p class="text-sm text-admin-muted">Live status <strong x-text="entryStatus(selected)"></strong></p>
        <label class="flex items-start gap-2 text-sm font-bold">
            <input type="checkbox" x-model="current.visible" class="mt-1">
            Show this provider on the homepage
        </label>
        <p class="text-xs leading-5 text-admin-muted">Visibility and order take effect after an Owner publishes. Turning visibility off withdraws a published entry.</p>
        <div class="grid gap-2 border-t border-admin-line pt-3">
            <h3 class="text-sm font-bold">Display Order</h3>
            <p class="text-sm text-admin-muted">Position <strong x-text="entryIndex(selected) + 1"></strong> of <span x-text="form.items.length"></span></p>
            <div class="flex flex-wrap gap-2">
                <x-admin.button variant="outline" @click="move(selected, -1)" x-bind:disabled="entryIndex(selected) === 0">Move up</x-admin.button>
                <x-admin.button variant="outline" @click="move(selected, 1)" x-bind:disabled="entryIndex(selected) === form.items.length - 1">Move down</x-admin.button>
            </div>
        </div>
        <a href="{{ route('admin.homepage.edit', ['section' => 'insurance']) }}" class="w-fit text-xs font-bold text-admin-forest underline">Edit the public disclaimer in Homepage</a>
    </section>
</div>

<div id="insurance-verification" x-show="workspace === 'verification'" class="grid gap-3">
    <section class="individual-editor-section">
        <h2 class="individual-editor-heading">Verification &amp; Notes</h2>
        <p class="text-xs leading-5 text-admin-muted">Confirm participation with the practice before publishing a new or materially changed provider. Patients should still confirm their individual coverage and benefits.</p>
        <label class="grid gap-1 text-sm font-bold">Verification Status
            <select x-model="current.verification_status" class="homepage-control">
                @foreach ($verificationStates as $value => $label)
                    <option value="{{ $value }}" @disabled($value === 'confirmed')>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <p x-text="verificationMessage" class="text-xs font-semibold text-admin-forest"></p>
        <label class="flex items-start gap-2 text-sm font-bold">
            <input type="checkbox" x-model="current.confirm" class="mt-1">
            I confirm the practice has verified this provider’s participation.
        </label>
        <p x-text="fieldError('confirm')" class="text-xs font-semibold text-red-800"></p>
        <label class="grid gap-1 text-sm font-bold">Internal Verification Notes
            <textarea x-model="current.notes" rows="4" maxlength="2000" class="homepage-control"></textarea>
            <span class="text-xs font-normal text-admin-muted">Keep patient information out of notes.</span>
        </label>
        <label class="grid gap-1 text-sm font-bold">Supporting Reference (Optional)
            <input x-model="current.reference" maxlength="200" class="homepage-control">
        </label>
        <label class="grid gap-1 text-sm font-bold">Review Date (Optional)
            <input type="date" x-model="current.review_on" class="homepage-control">
        </label>
    </section>
</div>
