<section x-show="section === 'contact'" x-cloak data-editor-section="contact" class="website-settings-fields">
    <div class="border-b border-admin-line pb-3">
        <h2>Contact Information</h2>
        <p class="mt-1 text-sm text-admin-muted">Manage the public telephone, general inquiry email, and fax.</p>
    </div>
    <x-admin.homepage-field section="contact" field="phone" label="Primary Telephone Number" inputmode="tel" maxlength="16" required hint="Include + and the country code. This number is used for click-to-call and appointment and portal assistance." />
    <x-admin.homepage-field section="contact" field="phone_label" label="Telephone Display Format" inputmode="tel" maxlength="32" required hint="Use the same number with the spacing and punctuation visitors should see." />
    <x-admin.homepage-field section="contact" field="email" label="General Inquiry Email" inputmode="email" maxlength="254" hint="Optional. Use for general, non-urgent inquiries." />
    <x-admin.homepage-field section="contact" field="fax" label="Fax Number" inputmode="tel" maxlength="32" hint="Optional. The existing website displays this in the footer." />
    <div class="rounded-xl border border-admin-line bg-admin-soft p-3">
        <p class="text-xs font-bold text-admin-muted">Published telephone</p>
        <p class="mt-1 font-semibold" x-text="published.contact?.phone_label || 'Unconfigured'"></p>
    </div>
</section>

<section x-show="section === 'location'" x-cloak data-editor-section="location" class="website-settings-fields">
    <div class="border-b border-admin-line pb-3">
        <h2>Office Location</h2>
        <p class="mt-1 text-sm text-admin-muted">Manage the address shared by the Contact page, homepage and footer.</p>
    </div>
    <x-admin.homepage-field section="location" field="label" label="Location Heading" maxlength="120" required />
    <x-admin.homepage-field section="location" field="street" label="Street Address" maxlength="120" required />
    <x-admin.homepage-field section="location" field="suite" label="Suite or Address Continuation" maxlength="120" />
    <x-admin.homepage-field section="location" field="city" label="City" maxlength="120" required />
    <div class="grid gap-3 sm:grid-cols-2">
        <x-admin.homepage-field section="location" field="region" label="State or Region" maxlength="120" required />
        <x-admin.homepage-field section="location" field="postal_code" label="Postal Code" maxlength="120" required />
    </div>
    <x-admin.homepage-field section="location" field="country" label="Country" maxlength="120" />
    <x-admin.homepage-field section="location" field="guidance" label="Arrival Guidance" kind="textarea" rows="3" maxlength="500" />
    <a href="{{ route('admin.homepage.edit', ['section' => 'office']) }}" class="text-sm font-semibold text-admin-forest underline underline-offset-4">Manage the office photo in the Homepage editor</a>
</section>

<section x-show="section === 'hours'" x-cloak data-editor-section="hours" class="website-settings-fields">
    <div class="border-b border-admin-line pb-3">
        <h2>Office Hours</h2>
        <p class="mt-1 text-sm text-admin-muted">The approved site provides guidance and has no published weekly hours. Tebra manages available appointments.</p>
    </div>
    <x-admin.homepage-field section="hours" field="guidance" label="Office Hours Guidance" kind="textarea" rows="3" maxlength="500" />
    <x-admin.homepage-field section="hours" field="timezone" label="Verified Practice Timezone" maxlength="80" hint="Enter the practice’s IANA timezone before setting weekly hours." />
    @foreach (\App\Support\ContactInformationContent::DAYS as $index => $day)
        <div class="grid gap-3 rounded-lg border border-admin-line p-3">
            <x-admin.homepage-field section="hours" :field="'days.'.$index.'.status'" :label="$day" kind="select" :choices="['unconfigured' => 'Unconfigured', 'open' => 'Open during stated hours', 'closed' => 'Closed']" />
            <div x-show="form.hours.days[{{ $index }}].status === 'open'" class="grid grid-cols-2 gap-2">
                <x-admin.homepage-field section="hours" :field="'days.'.$index.'.opens'" :label="$day.' Opening Time'" kind="time" />
                <x-admin.homepage-field section="hours" :field="'days.'.$index.'.closes'" :label="$day.' Closing Time'" kind="time" />
            </div>
        </div>
    @endforeach
</section>

<section x-show="section === 'map'" x-cloak data-editor-section="map" class="website-settings-fields">
    <div class="border-b border-admin-line pb-3">
        <h2>Map &amp; Directions</h2>
        <p class="mt-1 text-sm text-admin-muted">The Google map and directions use the same office address. Check the location whenever the address changes.</p>
    </div>
    <div class="rounded-xl border border-admin-line bg-admin-soft p-3">
        <p class="text-xs font-bold text-admin-muted">Office address used for directions</p>
        <p class="mt-1 break-words font-semibold" x-text="officeAddress()"></p>
    </div>
    <x-admin.homepage-field section="map" field="show_map" label="Show the Google Map" kind="toggle" />
    <x-admin.homepage-field section="map" field="show_directions" label="Show Directions" kind="toggle" />
    <a :href="'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(officeAddress())" target="_blank" rel="noopener noreferrer" class="inline-flex w-fit items-center gap-2 text-sm font-semibold text-admin-forest underline underline-offset-4">
        Check Directions on Google Maps <x-admin.icon name="external" class="size-4" />
    </a>
    <label class="flex items-start gap-2 text-sm">
        <input type="checkbox" class="mt-0.5" :checked="form.map.confirmed_address === officeAddress()" @change="form.map.confirmed_address = $el.checked ? officeAddress() : null" aria-describedby="contact-map-confirmation">
        <span>I verified the map and directions match this office address.</span>
    </label>
    <p id="contact-map-confirmation" x-text="errors['content.map.confirmed_address']?.[0]" class="text-xs font-semibold text-red-800"></p>
</section>

<section x-show="section === 'display'" x-cloak data-editor-section="display" class="website-settings-fields">
    <div class="border-b border-admin-line pb-3">
        <h2>Contact Display</h2>
        <p class="mt-1 text-sm text-admin-muted">Choose which optional contact methods appear and edit the labels on the Contact page.</p>
    </div>
    <x-admin.homepage-field section="display" field="show_email" label="Show General Inquiry Email" kind="toggle" />
    <x-admin.homepage-field section="display" field="show_fax" label="Show Fax in the Footer" kind="toggle" />
    <x-admin.homepage-field section="display" field="phone_heading" label="Telephone Heading" maxlength="120" required />
    <x-admin.homepage-field section="display" field="email_heading" label="Email Heading" maxlength="120" required />
    <x-admin.homepage-field section="display" field="visit_heading" label="Office Visit Heading" maxlength="120" required />
    <x-admin.homepage-field section="display" field="directions_label" label="Contact Page Directions Button" maxlength="120" required />
</section>
