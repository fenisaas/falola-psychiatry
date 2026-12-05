<section x-show="section === 'overview'" data-editor-section="overview" class="grid gap-4" x-cloak>
    <div class="border-b border-admin-line pb-3">
        <h2>Integration Overview</h2>
        <p class="mt-1 text-sm text-admin-muted">Tebra handles scheduling and patient portal access.</p>
    </div>
    <dl class="grid gap-3 text-sm">
        <div class="flex flex-wrap items-center justify-between gap-2"><dt>Provider</dt><dd class="font-bold text-admin-deep">Tebra</dd></div>
        <div class="flex flex-wrap items-center justify-between gap-2"><dt>Scheduling</dt><dd x-text="published.scheduling?.url ? 'Configured' : 'Not configured'"></dd></div>
        <div class="flex flex-wrap items-center justify-between gap-2"><dt>Patient Portal</dt><dd x-text="published.portal?.url ? 'Configured' : 'Not configured'"></dd></div>
        <div class="flex flex-wrap items-center justify-between gap-2"><dt>Scheduler presentation</dt><dd x-text="published.embed?.mode === 'iframe' ? 'Automatic embed' : 'External scheduling'"></dd></div>
        <div class="flex flex-wrap items-center justify-between gap-2"><dt>External fallback</dt><dd x-text="published.fallback?.url ? 'Separate Tebra URL' : (published.scheduling?.url ? 'Uses scheduling URL' : 'Not configured')"></dd></div>
        <div class="flex flex-wrap items-center justify-between gap-2"><dt>Published configuration</dt><dd x-text="publishedNumber ? 'Revision ' + publishedNumber : 'Not published'"></dd></div>
    </dl>
    <p x-show="pendingSections().length" x-text="'Pending changes in ' + pendingSections().map(key => sectionLabels[key]).join(', ')" class="rounded-lg bg-amber-50 p-2.5 text-sm text-admin-deep"></p>
    <div class="rounded-lg border border-admin-line bg-white p-3 text-sm" aria-live="polite">
        <p x-text="checkLabel(checks.manual)" class="font-bold text-admin-deep"></p>
        <p x-show="checks.manual" x-text="checks.manual?.date + ' · ' + checks.manual?.actor" class="mt-1 text-xs text-admin-muted"></p>
        <p x-show="checks.successful" x-text="'Most recent successful browser check · ' + checks.successful?.date" class="mt-1 text-xs text-admin-muted"></p>
    </div>
    <div class="flex flex-wrap gap-2">
        <x-admin.button variant="outline" @click="selectSection('scheduling')">Scheduling Settings</x-admin.button>
        <x-admin.button variant="outline" @click="selectSection('verification')">Connection Verification</x-admin.button>
    </div>
</section>

<section x-show="section === 'scheduling'" data-editor-section="scheduling" class="grid gap-4" x-cloak>
    <div class="border-b border-admin-line pb-3"><h2>Appointment Scheduling</h2><p class="mt-1 text-sm text-admin-muted">Appointment buttons continue to lead to the public Appointments page.</p></div>
    <x-admin.homepage-field section="scheduling" field="url" label="Tebra Scheduling URL" maxlength="500" required hint="Copy the approved hosted scheduler URL, including its practice key." />
    <p class="text-xs leading-5 wrap-anywhere text-admin-muted"><strong>Published destination</strong><br><span x-text="published.scheduling?.url || 'Not configured'"></span></p>
    <a x-show="checks.destinations?.scheduling" :href="checks.destinations?.scheduling" target="_blank" rel="noopener noreferrer" class="homepage-preview-action w-fit border border-admin-line">Open Saved Scheduler <x-admin.icon name="external" class="size-4" /></a>
</section>

<section x-show="section === 'portal'" data-editor-section="portal" class="grid gap-4" x-cloak>
    <div class="border-b border-admin-line pb-3"><h2>Patient Portal</h2><p class="mt-1 text-sm text-admin-muted">Patients authenticate on the external Tebra portal.</p></div>
    <x-admin.homepage-field section="portal" field="url" label="Tebra Patient Portal URL" maxlength="500" required />
    <p class="text-xs leading-5 wrap-anywhere text-admin-muted"><strong>Published destination</strong><br><span x-text="published.portal?.url || 'Not configured'"></span></p>
    <a x-show="checks.destinations?.portal" :href="checks.destinations?.portal" target="_blank" rel="noopener noreferrer" class="homepage-preview-action w-fit border border-admin-line">Open Saved Portal <x-admin.icon name="external" class="size-4" /></a>
</section>

<section x-show="section === 'embed'" data-editor-section="embed" class="grid gap-4" x-cloak>
    <div class="border-b border-admin-line pb-3"><h2>Embed Settings</h2><p class="mt-1 text-sm text-admin-muted">Choose how scheduling appears on the public Appointments page.</p></div>
    <x-admin.homepage-field section="embed" field="mode" label="Scheduler Presentation" kind="select" :choices="['iframe' => 'Automatically load the embedded scheduler', 'external' => 'External scheduling only']" required />
    <x-admin.homepage-field section="embed" field="timeout_ms" label="Loading Notice Delay (milliseconds)" kind="number" min="3000" max="30000" required hint="The delayed-loading notice appears after this period. Patients can still use the external scheduler." />
</section>

<section x-show="section === 'fallback'" data-editor-section="fallback" class="grid gap-4" x-cloak>
    <div class="border-b border-admin-line pb-3"><h2>Fallback Settings</h2><p class="mt-1 text-sm text-admin-muted">The external scheduling link stays visible when the embed is slow or unavailable.</p></div>
    <x-admin.homepage-field section="fallback" field="url" label="External Scheduler URL" maxlength="500" hint="Leave blank to use the Tebra Scheduling URL." />
    <p class="text-xs leading-5 wrap-anywhere text-admin-muted"><strong>Published fallback</strong><br><span x-text="published.fallback?.url || published.scheduling?.url || 'Not configured'"></span></p>
    <p class="text-sm text-admin-muted">
        @if ($publishedContactDetails['phone'])
            Phone assistance uses {{ $publishedContactDetails['phone']['label'] }}.
        @else
            The practice telephone is temporarily unavailable.
        @endif
        <a class="font-semibold text-admin-forest underline underline-offset-4" href="{{ route('admin.contact-information.edit') }}">Manage contact information</a>
    </p>
    <a x-show="checks.destinations?.fallback" :href="checks.destinations?.fallback" target="_blank" rel="noopener noreferrer" class="homepage-preview-action w-fit border border-admin-line">Open Saved Fallback <x-admin.icon name="external" class="size-4" /></a>
</section>

<section x-show="section === 'verification'" data-editor-section="verification" class="grid gap-4" x-cloak>
    <div class="border-b border-admin-line pb-3"><h2>Connection Verification</h2><p class="mt-1 text-sm text-admin-muted">Run a destination policy check or record what you observe in your browser.</p></div>
    <p class="text-xs font-bold text-admin-forest" x-text="previewMode === 'published' ? 'Checking the published configuration' : 'Checking the saved working configuration'"></p>
    <p x-show="dirty && previewMode === 'working'" class="text-xs text-amber-800">Save the draft to check your edits.</p>
    <div class="grid gap-2 rounded-xl border border-admin-line p-3">
        <h3 class="text-sm font-bold">Configuration Check</h3>
        <p class="text-xs leading-5 text-admin-muted">Checks URL format and approved destinations without contacting Tebra.</p>
        <p x-text="checks.policy ? checkLabel(checks.policy) + ' · ' + checks.policy.date : 'Verification pending'" class="text-xs"></p>
        <x-admin.button variant="outline" @click="recordCheck('configuration')" x-bind:disabled="verifying || (dirty && previewMode === 'working')" class="justify-self-start">Run Configuration Check</x-admin.button>
    </div>
    <div class="grid gap-3 rounded-xl border border-admin-line p-3">
        <h3 class="text-sm font-bold">Browser Verification</h3>
        <p class="text-xs leading-5 text-admin-muted">Open the saved links. Confirm the expected Tebra destinations and any redirects. Assess iframe compatibility separately. Record an inconclusive result if you cannot confirm an outcome.</p>
        <div class="flex flex-wrap gap-1.5">
            @foreach (['scheduling' => 'Scheduler', 'fallback' => 'Fallback', 'portal' => 'Portal'] as $key => $label)
                <a x-show="checks.destinations?.{{ $key }}" :href="checks.destinations?.{{ $key }}" target="_blank" rel="noopener noreferrer" class="homepage-preview-action border border-admin-line px-2">{{ $label }} <x-admin.icon name="external" class="size-3.5" /></a>
            @endforeach
        </div>
        <div class="grid gap-1">
            <label for="tebra-manual-result" class="text-xs font-bold">Browser Check Result</label>
            <select id="tebra-manual-result" x-model="manualResult" class="homepage-control">
                <option value="">Choose an outcome</option>
                <option value="passed">Successful</option>
                <option value="failed">Unsuccessful</option>
                <option value="inconclusive">Inconclusive</option>
            </select>
        </div>
        <label class="flex gap-2 text-xs"><input type="checkbox" x-model="attested"> I checked this saved configuration in my browser.</label>
        <x-admin.button variant="outline" @click="recordCheck('manual')" x-bind:disabled="verifying || !attested || !manualResult || (dirty && previewMode === 'working')" class="justify-self-start">Record Browser Result</x-admin.button>
        <p x-show="checks.manual" x-text="checkLabel(checks.manual) + ' · ' + checks.manual?.date + ' · ' + checks.manual?.actor" class="text-xs"></p>
    </div>
    <p x-show="verificationMessage" x-text="verificationMessage" role="status" class="text-sm text-admin-deep"></p>
</section>
