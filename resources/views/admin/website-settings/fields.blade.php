<section x-show="section === 'general'" data-editor-section="general" class="grid gap-4" x-cloak>
    <div class="border-b border-admin-line pb-3"><h2>General Settings</h2><p class="mt-1 text-sm text-admin-muted">Manage the practice name used in the shared website branding.</p></div>
    <x-admin.homepage-field section="general" field="name" label="Practice / Website Name" maxlength="90" required hint="Used for the home logo link, default logo alternative text, and footer copyright." />
</section>

<section x-show="section === 'branding'" data-editor-section="branding" class="grid gap-4" x-cloak>
    <div class="border-b border-admin-line pb-3"><h2>Branding</h2><p class="mt-1 text-sm text-admin-muted">Choose the images used by the public website.</p></div>
    @foreach (['header_logo' => 'Header Logo', 'footer_logo' => 'Footer Logo', 'favicon' => 'Favicon'] as $field => $label)
        <section class="grid gap-2.5 rounded-xl border border-admin-line p-3">
            <h3 class="text-sm font-bold">{{ $label }}</h3>
            <div class="flex min-h-16 items-center gap-3">
                <figure class="grid size-18 shrink-0 place-items-center rounded-lg border border-admin-line bg-stone-50 p-2">
                    <img :src="media[form.branding.{{ $field }}.media_id]?.url || @js(asset($field === 'favicon' ? 'favicon.ico' : \App\Support\WebsiteSettingsContent::LOGO_PATH))" alt="" class="size-full object-contain">
                </figure>
                <div class="min-w-0 text-xs text-admin-muted">
                    <p class="font-semibold wrap-anywhere text-admin-deep" x-text="media[form.branding.{{ $field }}.media_id]?.name || 'Bundled {{ $field === 'favicon' ? 'favicon' : 'logo' }}'"></p>
                    <p x-text="imageDetails(media[form.branding.{{ $field }}.media_id])"></p>
                </div>
            </div>
            @if ($field === 'favicon')
                <p class="text-xs leading-5 text-admin-muted">Choose a square PNG from the Media Library.</p>
            @else
                <x-admin.homepage-field section="branding" :field="$field.'.alt'" :label="$label.' Alternative Text'" hint="Leave blank to use the practice name." maxlength="160" />
            @endif
            <div class="flex flex-wrap gap-2">
                <x-admin.button variant="outline" @click="pickImage('{{ $field }}')" class="text-xs"><x-admin.icon name="image" class="size-4" /> Choose {{ $label }}</x-admin.button>
                <x-admin.button variant="outline" x-show="form.branding.{{ $field }}.media_id" @click="form.branding.{{ $field }}.media_id = null" class="text-xs" x-cloak>Use Bundled {{ $label }}</x-admin.button>
            </div>
            <p x-show="errors['content.branding.{{ $field }}.media_id']" x-text="errors['content.branding.{{ $field }}.media_id']?.[0]" class="text-xs font-semibold text-red-800"></p>
        </section>
    @endforeach
    <a href="{{ route('admin.media.index') }}" target="_blank" rel="noopener noreferrer" class="text-sm font-bold text-admin-forest underline">Open Media Library</a>
</section>

<section x-show="section === 'header'" data-editor-section="header" class="grid gap-4" x-cloak>
    <div class="border-b border-admin-line pb-3"><h2>Header &amp; Navigation</h2><p class="mt-1 text-sm text-admin-muted">Manage the same navigation on desktop and mobile.</p></div>
    @include('admin.website-settings.links', ['group' => 'header'])
    <div class="grid gap-3 border-t border-admin-line pt-4">
        <h3 class="text-sm font-bold">Patient Access Buttons</h3>
        <x-admin.homepage-field section="header" field="appointment_label" label="Appointment Button Label" maxlength="35" required />
        <x-admin.homepage-field section="header" field="portal_label" label="Patient Portal Button Label" maxlength="35" required />
        <p class="text-xs leading-5 text-admin-muted">These buttons retain their existing appointment and patient portal destinations.</p>
    </div>
</section>

<section x-show="section === 'footer'" data-editor-section="footer" class="grid gap-4" x-cloak>
    <div class="border-b border-admin-line pb-3"><h2>Footer</h2><p class="mt-1 text-sm text-admin-muted">Manage the public footer description, quick links and copyright.</p></div>
    <x-admin.homepage-field section="footer" field="description" kind="textarea" label="Practice Description" maxlength="350" rows="3" required />
    <x-admin.homepage-field section="footer" field="heading" label="Quick Links Heading" maxlength="40" required />
    @include('admin.website-settings.links', ['group' => 'footer'])
    <x-admin.homepage-field section="footer" field="rights" label="Copyright Wording" maxlength="90" hint="The current year and practice name are added automatically." required />
</section>

<section x-show="section === 'social'" data-editor-section="social" class="grid gap-4" x-cloak>
    <div class="border-b border-admin-line pb-3"><h2>Social Media</h2><p class="mt-1 text-sm text-admin-muted">Add approved profiles to the public footer.</p></div>
    <p x-show="!form.social.profiles.length" class="rounded-lg border border-admin-line bg-stone-50 p-3 text-sm text-admin-muted">No social profiles configured.</p>
    <template x-for="(profile, index) in form.social.profiles" :key="index">
        <fieldset class="grid gap-3 rounded-xl border border-admin-line p-3">
            <legend class="px-1 text-sm font-bold" x-text="'Profile ' + (index + 1)"></legend>
            <div class="grid gap-1">
                <label :for="'website-social-platform-' + index" class="text-xs font-bold">Platform</label>
                <select :id="'website-social-platform-' + index" x-model="profile.platform" class="homepage-control">
                    @foreach (\App\Support\WebsiteSettingsContent::PLATFORMS as $value => [$label])
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid gap-1">
                <label :for="'website-social-url-' + index" class="text-xs font-bold">Profile URL</label>
                <input :id="'website-social-url-' + index" type="url" x-model="profile.url" :aria-invalid="Boolean(errors['content.social.profiles.' + index + '.url'])" :aria-describedby="'website-social-url-error-' + index" maxlength="350" class="homepage-control">
                <span :id="'website-social-url-error-' + index" x-show="errors['content.social.profiles.' + index + '.url']" x-text="errors['content.social.profiles.' + index + '.url']?.[0]" class="text-xs text-red-800"></span>
            </div>
            <div class="grid gap-1">
                <label :for="'website-social-label-' + index" class="text-xs font-bold">Display Label</label>
                <input :id="'website-social-label-' + index" x-model="profile.label" :aria-invalid="Boolean(errors['content.social.profiles.' + index + '.label'])" :aria-describedby="'website-social-label-error-' + index" maxlength="80" class="homepage-control">
                <span :id="'website-social-label-error-' + index" x-show="errors['content.social.profiles.' + index + '.label']" x-text="errors['content.social.profiles.' + index + '.label']?.[0]" class="text-xs text-red-800"></span>
            </div>
            <label class="flex min-h-9 items-center gap-2 text-sm"><input type="checkbox" x-model="profile.visible"> Show this profile</label>
            <div class="flex flex-wrap gap-1.5">
                <x-admin.button variant="outline" @click="moveItem(form.social.profiles, index, -1)" x-bind:disabled="index === 0" class="text-xs">Move up</x-admin.button>
                <x-admin.button variant="outline" @click="moveItem(form.social.profiles, index, 1)" x-bind:disabled="index === form.social.profiles.length - 1" class="text-xs">Move down</x-admin.button>
                <x-admin.button variant="outline" @click="form.social.profiles.splice(index, 1)" class="text-xs">Remove</x-admin.button>
            </div>
        </fieldset>
    </template>
    <x-admin.button variant="outline" @click="addProfile()" x-bind:disabled="form.social.profiles.length >= 8" class="justify-self-start"><x-admin.icon name="plus" class="size-4" /> Add Social Profile</x-admin.button>
</section>

<section x-show="section === 'preferences'" data-editor-section="preferences" class="grid gap-4" x-cloak>
    <div class="border-b border-admin-line pb-3"><h2>Website Preferences</h2><p class="mt-1 text-sm text-admin-muted">Manage how the public navigation behaves while scrolling.</p></div>
    <x-admin.homepage-field section="preferences" field="sticky_header" kind="toggle" label="Keep Header Visible on Scroll" hint="Keeps navigation and patient access buttons at the top of the screen as visitors scroll." />
</section>
