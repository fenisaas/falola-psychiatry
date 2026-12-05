<?php

namespace App\Support;

use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class InsuranceCollection
{
    public const SLUG = 'accepted-insurance';

    public const TITLE = 'Accepted Insurance';

    public const VERIFICATION_STATES = [
        'pending' => 'Awaiting practice confirmation',
        'confirmed' => 'Practice-confirmed',
        'review' => 'Further review needed',
        'withdrawn' => 'Participation withdrawn',
    ];

    public const BADGES = [
        'Medicare', 'United Health care', 'Blue Cross Blue Shield', 'Aetna', 'Curative', 'Cigna', 'ChampVa', 'Viva',
    ];

    private const EDITABLE = ['id', 'name', 'display_name', 'media_id', 'alt', 'use_badge', 'visible', 'verification_status', 'notes', 'reference', 'review_on'];

    public function page(bool $working = true): ?CmsPage
    {
        if (! app()->isProduction() && ! Schema::hasTable('cms_pages')) {
            return null;
        }

        return CmsPage::query()->where('slug', self::SLUG)
            ->with($working ? ['currentDraft', 'publishedRevision'] : ['publishedRevision'])->first();
    }

    public function rows(?CmsRevision $revision): array
    {
        return $revision === null ? [] : array_column($revision->sections, 'fields', 'key')['collection']['items'];
    }

    public function pack(array $providers): array
    {
        $mediaIds = fn (array $rows): array => array_values(array_unique(array_filter(array_column($rows, 'media_id'))));

        return [[
            'key' => 'collection',
            'fields' => [
                'items' => array_values($providers),
                'public_media_ids' => $mediaIds(array_filter($providers, fn (array $provider): bool => $provider['visible'])),
            ],
            'media_ids' => $mediaIds($providers),
        ]];
    }

    private function embedded(?CmsRevision $homepage): mixed
    {
        $fields = array_column($homepage?->sections ?? [], 'fields', 'key')['insurance'] ?? [];

        return $fields['providers'] ?? $fields['entries'] ?? $fields['items'] ?? null;
    }

    public function hasEmbeddedRows(?CmsRevision $homepage): bool
    {
        return $this->embedded($homepage) !== null;
    }

    public function legacyRows(?CmsRevision $homepage): array
    {
        $entries = $this->embedded($homepage) ?? config('practice.insurance_providers', []);
        if (! is_array($entries) || ! array_is_list($entries)) {
            throw new ReleaseFailure('Existing Homepage insurance entries need review before import.');
        }

        $providers = [];
        foreach ($entries as $index => $entry) {
            $entry = is_string($entry) ? ['name' => $entry] : $entry;
            if (! is_array($entry) || ! is_string($entry['name'] ?? null) || blank($entry['name'])
                || (isset($entry['display_name']) && ! is_string($entry['display_name']))
                || (isset($entry['visible']) && ! is_bool($entry['visible']))) {
                throw new ReleaseFailure('An existing Homepage insurance provider needs review before import.');
            }

            $image = $entry['image'] ?? $entry['logo'] ?? [];
            if (! is_array($image) || (isset($image['bundled_path']) && ! is_string($image['bundled_path']))) {
                throw new ReleaseFailure('An existing Homepage insurer logo needs review before import.');
            }
            $id = $entry['media_id'] ?? $image['media_id'] ?? null;
            $alt = $entry['alt'] ?? $image['alt'] ?? null;
            if (isset($image['bundled_path']) && $id === null) {
                $id = CmsMedia::query()->where('disk', 'bundled')->where('path', $image['bundled_path'])->value('id');
                if ($id === null) {
                    throw new ReleaseFailure('An existing Homepage insurer logo is missing from the media catalog.');
                }
            }
            if (($id !== null && (! is_int($id) || ! CmsMedia::query()->whereKey($id)->first()?->isAvailable()))
                || ($alt !== null && ! is_string($alt))) {
                throw new ReleaseFailure('An existing Homepage insurer logo metadata record needs review before import.');
            }

            $badge = in_array($entry['name'], self::BADGES, true) ? $entry['name'] : null;
            $visible = $entry['visible'] ?? true;
            $providers[] = [
                'id' => 'legacy-'.($index + 1),
                'name' => $entry['name'],
                'display_name' => $entry['display_name'] ?? null,
                'media_id' => $id,
                'alt' => $alt ?? ($id === null ? null : $entry['name']),
                'badge' => $badge,
                'use_badge' => $id === null && $badge !== null,
                'visible' => $visible,
                'ever_visible' => $visible,
                'verification_status' => 'pending',
                'verification' => null,
                'notes' => null,
                'reference' => null,
                'review_on' => null,
            ];
        }

        return $providers;
    }

    public function published(?CmsRevision $homepage = null, bool $preview = false): array
    {
        $page = $this->page(working: false);
        $rows = $page === null ? $this->legacyRows($homepage) : $this->rows($page->publishedRevision);

        return $this->publicEntries($rows, $preview);
    }

    public function historical(CmsRevision $homepage): array
    {
        $id = array_column($homepage->sections, 'fields', 'key')['insurance']['collection_revision'] ?? null;
        $rows = $id === null
            ? $this->legacyRows($homepage)
            : $this->rows($this->page(working: false)?->revisions()->whereNotNull('published_at')->find($id));

        return $this->publicEntries($rows, preview: true);
    }

    public function publicEntries(array $providers, bool $preview = false, ?string $selected = null): array
    {
        $visible = array_filter($providers, fn (array $provider): bool => $provider['visible'] || $provider['id'] === $selected);
        $media = CmsMedia::query()->findMany(array_filter(array_column($visible, 'media_id')))
            ->filter(fn (CmsMedia $image): bool => $image->isAvailable())->keyBy('id');

        return array_values(array_map(fn (array $provider): array => [
            'id' => $provider['id'],
            'name' => $provider['display_name'] ?: $provider['name'],
            'image' => $provider['media_id'] === null ? null : $media->get($provider['media_id'])?->url($preview),
            'alt' => $provider['alt'],
            'badge' => $provider['use_badge'] ? $provider['badge'] : null,
        ], $visible));
    }

    public function editable(array $rows): array
    {
        return array_map(fn (array $row): array => array_intersect_key($row, array_flip(self::EDITABLE)) + ['confirm' => false], $rows);
    }

    public function validate(mixed $input, array $working, Administrator $actor, bool $recordConfirmation = true): array
    {
        $keys = implode(',', [...self::EDITABLE, 'confirm']);
        $rows = Validator::validate(['content' => $input], [
            'content' => ['required', 'array:items'],
            'content.items' => ['present', 'list'],
            'content.items.*' => ['required', 'array:'.$keys, 'required_array_keys:'.$keys],
            'content.items.*.id' => ['required', 'string', 'distinct:strict', 'max:40'],
            'content.items.*.name' => ['required', 'string', 'max:150'],
            'content.items.*.display_name' => ['nullable', 'string', 'max:150'],
            'content.items.*.media_id' => ['nullable', 'integer', 'min:1'],
            'content.items.*.alt' => ['nullable', 'string', 'max:250'],
            'content.items.*.use_badge' => ['required', 'boolean:strict'],
            'content.items.*.visible' => ['required', 'boolean:strict'],
            'content.items.*.verification_status' => ['required', Rule::in(array_keys(self::VERIFICATION_STATES))],
            'content.items.*.notes' => ['nullable', 'string', 'max:2000'],
            'content.items.*.reference' => ['nullable', 'string', 'max:200'],
            'content.items.*.review_on' => ['nullable', 'date_format:Y-m-d'],
            'content.items.*.confirm' => ['required', 'boolean:strict'],
        ])['content']['items'];
        $before = array_column($working, null, 'id');
        if (array_diff(array_keys($before), array_column($rows, 'id')) !== []) {
            throw ValidationException::withMessages(['content.items' => 'Keep existing providers in the collection and withdraw them using visibility.']);
        }

        $media = CmsMedia::query()->findMany(array_filter(array_column($rows, 'media_id')))->keyBy('id');
        foreach ($rows as $index => &$row) {
            $previous = $before[$row['id']] ?? null;
            if ($previous === null && ! Str::isUuid($row['id'])) {
                throw ValidationException::withMessages(["content.items.{$index}.id" => 'Add the provider from the editor.']);
            }
            $row['media_id'] = $row['media_id'] === null ? null : (int) $row['media_id'];
            if ($row['media_id'] !== null && ! $media->get($row['media_id'])?->isAvailable()
                && $row['media_id'] !== ($previous['media_id'] ?? null)) {
                throw ValidationException::withMessages(["content.items.{$index}.media_id" => 'Choose an available JPEG, PNG or WebP logo.']);
            }

            $row['badge'] = $previous['badge'] ?? null;
            $row['use_badge'] = $row['use_badge'] && $row['badge'] !== null && $row['media_id'] === null;
            $row['ever_visible'] = $previous['ever_visible'] ?? false;
            $row['verification'] = null;
            if ($previous && $row['verification_status'] === 'confirmed'
                && ($previous['verification']['fingerprint'] ?? null) === $this->fingerprint($row)) {
                $row['verification'] = $previous['verification'];
            }
            if ($row['confirm'] && $recordConfirmation) {
                $row['verification_status'] = 'confirmed';
                $row['verification'] = [
                    'fingerprint' => $this->fingerprint($row), 'administrator_id' => $actor->id, 'recorded_at' => now()->toIso8601String(),
                ];
            } elseif ($row['verification_status'] === 'confirmed' && ! $row['verification']) {
                $row['verification_status'] = 'review';
            }
            unset($row['confirm']);
        }

        return $rows;
    }

    public function forPublication(array $providers, array $published): array
    {
        $live = array_column($published, null, 'id');
        $errors = [];
        foreach ($providers as $index => &$provider) {
            $previous = $live[$provider['id']] ?? null;
            if (! $provider['visible']) {
                if ($previous && $previous['visible']) {
                    $provider['verification_status'] = 'withdrawn';
                    $provider['verification'] = null;
                }

                continue;
            }

            $legacy = $previous && $previous['visible'] && $previous['verification_status'] === 'pending'
                && $provider['verification_status'] === 'pending' && $this->fingerprint($previous) === $this->fingerprint($provider);
            $verified = $provider['verification_status'] === 'confirmed'
                && ($provider['verification']['fingerprint'] ?? null) === $this->fingerprint($provider);
            if (! $legacy && ! $verified) {
                $errors["content.items.{$index}.confirm"] = 'Confirm current practice participation before publishing this provider.';
            }
            if ($provider['media_id'] !== null && blank($provider['alt'])) {
                $errors["content.items.{$index}.alt"] = 'Describe the logo for screen reader users.';
            }
            $provider['ever_visible'] = true;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $providers;
    }

    public function restoreEntry(array $current, array $source): array
    {
        $restored = array_replace($current, array_intersect_key($source, array_flip(['name', 'display_name', 'media_id', 'alt', 'use_badge'])));
        if ($this->fingerprint($current) !== $this->fingerprint($restored)) {
            $restored['verification'] = null;
            $restored['verification_status'] = 'review';
        }

        return $restored;
    }

    private function fingerprint(array $row): string
    {
        return hash('sha256', serialize([$row['name'], $row['display_name']]));
    }
}
